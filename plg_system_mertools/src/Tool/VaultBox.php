<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * The encryption of customers' data, without the database: the site holds only a public key, so it can
 * seal a text or a file but not read it back. The secret key is kept wrapped by a password that is never
 * stored (Argon2id); the recovery key, shown once, is the secret key itself. Also the masks written in
 * the place of what was sealed: the first letter of names, stars for everything else, always as many, so
 * the length says nothing.
 */

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

final class VaultBox
{
    public const MIN_PASSWORD = 20;

    public const STARS = '*****';

    /** the start of a sealed file: then its tag, the sealed key of the file, the header of the stream and its chunks */
    private const MAGIC = 'MTVAULT1';

    /** magic, tag (32), sealed key (32 + 48) */
    private const HEAD = 120;

    private const CHUNK = 65536;

    /** Argon2id: about 0.2 s and 64 MB a try, which a shared hosting still allows */
    private const OPS = 4;

    private const MEM = 67108864;

    /** fields of Forms that say nothing of who sent them (amounts, votes) or only name a file by its number */
    private const FORM_PLAIN = ['total', 'calculation', 'poll', 'rating', 'signature'];

    public static function supported(): bool
    {
        return \function_exists('sodium_crypto_box_seal') && \function_exists('sodium_crypto_pwhash')
            && \function_exists('sodium_crypto_secretstream_xchacha20poly1305_init_push');
    }

    // ---------------------------------------------------------------- the key

    /** @return array{0: array, 1: string} the record to store and the recovery key to show once */
    public static function create(#[\SensitiveParameter] string $password): array
    {
        $pair   = sodium_crypto_box_keypair();
        $secret = sodium_crypto_box_secretkey($pair);

        return [
            ['public' => base64_encode(sodium_crypto_box_publickey($pair))] + self::wrap($secret, $password),
            implode('-', str_split(sodium_bin2hex($secret), 4)),
        ];
    }

    /** the secret key wrapped by a password: the part of the record a new password changes */
    public static function wrap(#[\SensitiveParameter] string $secret, #[\SensitiveParameter] string $password): array
    {
        $salt  = random_bytes(SODIUM_CRYPTO_PWHASH_SALTBYTES);
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return [
            'salt'   => base64_encode($salt),
            'ops'    => self::OPS,
            'mem'    => self::MEM,
            'nonce'  => base64_encode($nonce),
            'secret' => base64_encode(sodium_crypto_secretbox($secret, $nonce, self::derive($password, $salt, self::OPS, self::MEM))),
        ];
    }

    /** The secret key for the password or the recovery key; null when it is neither. */
    public static function open(array $record, #[\SensitiveParameter] string $password): ?string
    {
        $fits = static fn (string $secret) => hash_equals(base64_decode($record['public']), sodium_crypto_box_publickey_from_secretkey($secret));
        $hex  = (string) preg_replace('/[\s-]+/', '', $password);
        // a password may look like a recovery key too, so one that does not fit is tried as a password
        if (preg_match('/^[0-9a-f]{64}$/i', $hex) && $fits(sodium_hex2bin($hex))) {
            return sodium_hex2bin($hex);
        }
        $secret = sodium_crypto_secretbox_open(base64_decode($record['secret']), base64_decode($record['nonce']),
            self::derive($password, base64_decode($record['salt']), (int) $record['ops'], (int) $record['mem']));

        return $secret !== false && $fits($secret) ? $secret : null;
    }

    private static function derive(#[\SensitiveParameter] string $password, string $salt, int $ops, int $mem): string
    {
        return sodium_crypto_pwhash(SODIUM_CRYPTO_SECRETBOX_KEYBYTES, $password, $salt, $ops, $mem, SODIUM_CRYPTO_PWHASH_ALG_ARGON2ID13);
    }

    // ---------------------------------------------------------------- texts ($public: as in the record)

    public static function seal(#[\SensitiveParameter] string $plain, string $public): string
    {
        return base64_encode(sodium_crypto_box_seal($plain, base64_decode($public)));
    }

    /** null when it was sealed for another key or is damaged */
    public static function unseal(string $sealed, #[\SensitiveParameter] string $secret): ?string
    {
        $plain = sodium_crypto_box_seal_open((string) base64_decode($sealed), self::pair($secret));

        return $plain === false ? null : $plain;
    }

    private static function pair(#[\SensitiveParameter] string $secret): string
    {
        return sodium_crypto_box_keypair_from_secretkey_and_publickey($secret, sodium_crypto_box_publickey_from_secretkey($secret));
    }

    // ---------------------------------------------------------------- files

    /** Sealed for this key? The tag tells it from a customer's own file that only begins like one. */
    public static function isSealedFile(string $path, string $public): bool
    {
        $head = (string) @file_get_contents($path, false, null, 0, self::HEAD);

        return \strlen($head) === self::HEAD && hash_equals(self::tag(substr($head, \strlen(self::MAGIC) + 32), $public), substr($head, 0, \strlen(self::MAGIC) + 32));
    }

    /** @param string $sealed the sealed key of the file */
    private static function tag(string $sealed, string $public): string
    {
        return self::MAGIC . hash_hmac('sha256', $sealed, $public, true);
    }

    /** the public key, as in the record, of a secret one */
    public static function publicOf(#[\SensitiveParameter] string $secret): string
    {
        return base64_encode(sodium_crypto_box_publickey_from_secretkey($secret));
    }

    /** The file replaced by its sealed version, once that has been read back and found the same. */
    public static function sealFile(string $path, string $public): bool
    {
        $in = @fopen($path, 'rb');
        if (!$in) {
            return false;
        }
        $tmp = $path . '.mtv';
        $out = @fopen($tmp, 'wb');
        if (!$out) {
            fclose($in);

            return false;
        }
        $size = fstat($in)['size'] ?? -1;
        $read = 0;
        $key  = sodium_crypto_secretstream_xchacha20poly1305_keygen();
        [$state, $header] = sodium_crypto_secretstream_xchacha20poly1305_init_push($key);
        $sealed = sodium_crypto_box_seal($key, base64_decode($public));
        $hash   = hash_init('sha256');
        $ok   = self::write($out, self::tag($sealed, $public) . $sealed . $header);
        do {
            $chunk = (string) stream_get_contents($in, self::CHUNK);
            $last  = \strlen($chunk) < self::CHUNK;
            $read += \strlen($chunk);
            hash_update($hash, $chunk);
            $ok = $ok && self::write($out, sodium_crypto_secretstream_xchacha20poly1305_push($state, $chunk, '', $last
                ? SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL : SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_MESSAGE));
        } while (!$last && $ok);
        fclose($in);
        // a disk that fails half-way looks like the end of the file
        $ok = fclose($out) && $ok && $read === $size;
        if ($ok) {
            $back = hash_init('sha256');
            $ok   = self::stream($tmp, static fn (string $sealed) => $key, static function (string $chunk) use ($back): void {
                hash_update($back, $chunk);
            }) && hash_equals(hash_final($hash), hash_final($back));
        }

        return self::replace($tmp, $path, $ok);
    }

    /** The sealed file's content given to $out in parts; false when it is not whole or not for this key. */
    public static function readFile(string $path, #[\SensitiveParameter] string $secret, callable $out): bool
    {
        return self::stream($path, static fn (string $sealed) => sodium_crypto_box_seal_open($sealed, self::pair($secret)), $out);
    }

    /** The sealed file replaced by its original. */
    public static function restoreFile(string $path, #[\SensitiveParameter] string $secret): bool
    {
        $tmp = $path . '.mtv';
        $to  = @fopen($tmp, 'wb');
        if (!$to) {
            return false;
        }
        $written = true;
        $ok      = self::readFile($path, $secret, static function (string $chunk) use ($to, &$written): void {
            $written = $written && self::write($to, $chunk);
        });

        return self::replace($tmp, $path, fclose($to) && $ok && $written);
    }

    private static function stream(string $path, callable $keyOf, callable $out): bool
    {
        $in = @fopen($path, 'rb');
        if (!$in) {
            return false;
        }
        try {
            if (!str_starts_with((string) stream_get_contents($in, \strlen(self::MAGIC) + 32), self::MAGIC)) {
                return false;
            }
            $sealed = (string) stream_get_contents($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_KEYBYTES + SODIUM_CRYPTO_BOX_SEALBYTES);
            $header = (string) stream_get_contents($in, SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES);
            if (\strlen($header) !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_HEADERBYTES || ($key = $keyOf($sealed)) === false) {
                return false;
            }
            $state = sodium_crypto_secretstream_xchacha20poly1305_init_pull($header, $key);
            do {
                $chunk = (string) stream_get_contents($in, self::CHUNK + SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES);
                $got   = \strlen($chunk) < SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_ABYTES ? false
                    : sodium_crypto_secretstream_xchacha20poly1305_pull($state, $chunk);
                if ($got === false) {
                    return false;
                }
                $out($got[0]);
            } while ($got[1] !== SODIUM_CRYPTO_SECRETSTREAM_XCHACHA20POLY1305_TAG_FINAL);

            return stream_get_contents($in, 1) === '';
        } finally {
            fclose($in);
        }
    }

    /** @param resource $to */
    private static function write($to, string $data): bool
    {
        return fwrite($to, $data) === \strlen($data);
    }

    private static function replace(string $tmp, string $path, bool $ok): bool
    {
        if ($ok) {
            $perms = @fileperms($path);
            $perms === false || @chmod($tmp, $perms & 0777);
            $ok = @rename($tmp, $path);
        }
        if (!$ok) {
            @unlink($tmp);
        }

        return $ok;
    }

    // ---------------------------------------------------------------- masks

    /** Does the title of a field ask for a person's name? Only then the first letters stay. */
    public static function isName(string $title): bool
    {
        return (bool) preg_match('/\bname\b|\b(first|last|sur|full)name\b|\bimi(ę|e|ona)\b|nazwisk/iu', $title)
            && !preg_match('/\b(company|business|firm|user|street|product)/iu', $title);
    }

    public static function mask(string $value, bool $name): string
    {
        if (!$name) {
            return self::STARS;
        }
        $words = preg_split('/\s+/u', trim(html_entity_decode(strip_tags($value), ENT_QUOTES, 'UTF-8')), -1, PREG_SPLIT_NO_EMPTY) ?: [''];

        // more than four words are not a name but a text typed there
        return \count($words) > 4 ? self::STARS
            : implode(' ', array_map(static fn (string $w) => (preg_match('/^\p{L}/u', $w, $m) ? $m[0] : '') . self::STARS, $words));
    }

    /** the name of a file: only a known extension stays, as in "cv.Kowalski" it is a name */
    public static function maskFile(string $name): string
    {
        $known = '/\.(pdf|jpe?g|png|gif|webp|avif|heic|svg|tiff?|bmp|psd|ai|eps|cdr|docx?|odt|rtf|txt|xlsx?|ods|csv|pptx?|zip|rar|7z|mp[34]|mov|wav|dwg|dxf|stl)$/iD';

        return self::STARS . (preg_match($known, $name, $m) ? $m[0] : '');
    }

    public static function isMasked(string $value): bool
    {
        return str_contains($value, self::STARS);
    }

    /**
     * The message of a submission of Balbooa Forms as its list of fields: JSON, or before Forms 2.2 the
     * fields joined by its own separators. Null when it is neither.
     *
     * @return ?list<object>
     */
    public static function formFields(string $message): ?array
    {
        // JSON first: the separators may be typed in an answer
        $fields = json_decode($message);
        if (\is_array($fields)) {
            return array_values(array_filter($fields, 'is_object'));
        }
        if (str_contains($message, '|-_-|')) {
            // title|-_-|answer|-_-|type_-_ again and again; an answer may hold the separators too
            preg_match_all('/(.*?)\|-_-\|(.*?)\|-_-\|([a-z0-9-]*)(?:_-_|$)/siD', $message, $found, PREG_SET_ORDER);
            $fields = array_map(static fn (array $m) => (object) ['title' => $m[1], 'message' => $m[2], 'type' => $m[3]], $found);
            $rest   = substr($message, \strlen(implode('', array_column($found, 0))));

            return $rest === '' ? $fields : [...$fields, (object) ['title' => '', 'message' => $rest, 'type' => '']];
        }

        return null;
    }

    /** The message with its answers masked, in the format it had; null when it cannot be read. */
    public static function maskForm(string $message): ?string
    {
        $fields = self::formFields($message);
        if ($fields === null) {
            return null;
        }
        foreach ($fields as $field) {
            // the number of a payment, which Forms adds as a field of its own, stays to find the payment by
            $payment = !isset($field->field_id) && \in_array($field->title ?? '', ['Payment Id', 'Transaction Id', 'Invoice Id'], true);
            if (($field->message ?? '') !== '' && !$payment && !\in_array($field->type ?? '', self::FORM_PLAIN, true)) {
                $text           = \is_string($field->message) ? $field->message : '';
                // Forms 1 kept the name of a file as the answer
                $field->message = ($field->type ?? '') === 'upload' ? self::maskFile($text) : self::mask($text, self::isName((string) ($field->title ?? '')));
            }
        }
        if (!\is_array(json_decode($message))) {
            $old = implode('_-_', array_map(static fn (object $f) => $f->title . '|-_-|' . $f->message . '|-_-|' . $f->type, $fields));

            return $old . (str_ends_with($message, '_-_') ? '_-_' : '');
        }
        $json = json_encode($fields);

        return $json === false ? null : $json;
    }
}
