<?php

/*
 * The encryption of customers' data (Tool/VaultBox), without Joomla: the key by password and by the
 * recovery key, texts, files (also at the edges of a chunk, damaged, cut short), the masks, and the
 * messages of Forms in both of its formats.
 */

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/VaultBox.php';

use Merserwis\Plugin\System\MerTools\Tool\VaultBox as V;

$fail  = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-64s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . substr(var_export($got, true), 0, 300) . ' exp=' . substr(var_export($exp, true), 0, 300));
};

[$key, $recovery] = V::create('zażółć gęślą jaźń 1');
$secret = V::open($key, 'zażółć gęślą jaźń 1');
$check('the password opens', strlen((string) $secret), 32);
$check('a wrong one does not', V::open($key, 'zażółć gęślą jaźń 2'), null);
$check('the recovery key opens the same', V::open($key, ' ' . strtoupper($recovery) . "\n"), $secret);
$check('another recovery key does not', V::open($key, str_repeat('ab', 32)), null);
$check('the record holds no secret in the clear', str_contains(json_encode($key), base64_encode($secret)), false);
$new = V::wrap($secret, 'another password 9') + $key;
$check('a new password opens the same key', V::open($new, 'another password 9'), $secret);
$check('the old one no more', V::open($new, 'zażółć gęślą jaźń 1'), null);
$check('the recovery key still does', V::open($new, $recovery), $secret);

$hex = '0123456789abcdef-0123456789abcdef-0123456789abcdef-0123456789abcdef';
$check('a password that looks like a recovery key opens', V::open(V::wrap($secret, $hex) + $key, $hex), $secret);

$sealed = V::seal('Łódź, ul. Długa 5', $key['public']);
$check('a text back', V::unseal($sealed, $secret), 'Łódź, ul. Długa 5');
$check('the same text sealed twice differs', V::seal('a', $key['public']) === V::seal('a', $key['public']), false);
$check('not with another key', V::unseal($sealed, random_bytes(32)), null);

$file = tempnam(sys_get_temp_dir(), 'mtv');
foreach ([0, 1, 65535, 65536, 65537, 200000] as $size) {
    $plain = $size ? random_bytes($size) : '';
    file_put_contents($file, $plain);
    $ok = V::sealFile($file, $key['public']);
    $check("a file of $size bytes sealed", [$ok, V::isSealedFile($file, $key['public']), $size > 9 && str_contains(file_get_contents($file), substr($plain, 0, 10))], [true, true, false]);
    $got = '';
    $check('  read', [V::readFile($file, $secret, function ($c) use (&$got) { $got .= $c; }), $got === $plain], [true, true]);
    $check('  restored', [V::restoreFile($file, $secret), file_get_contents($file) === $plain, is_file($file . '.mtv')], [true, true, false]);
}
V::sealFile($file, $key['public']);
$whole = file_get_contents($file);
file_put_contents($file, substr($whole, 0, 131000));
$check('a file cut short is refused and left', [V::restoreFile($file, $secret), filesize($file)], [false, 131000]);
$whole[70000] = chr(ord($whole[70000]) ^ 1);
file_put_contents($file, $whole);
$check('a damaged one too', V::restoreFile($file, $secret), false);
foreach (['MTVAULT1 dane osobowe', 'MTVAULT1' . str_repeat('x', 500)] as $plain) {
    file_put_contents($file, $plain);
    $check('a file of a customer that begins like a sealed one', [V::isSealedFile($file, $key['public']), V::sealFile($file, $key['public']), str_contains(file_get_contents($file), substr($plain, 8)),
        V::restoreFile($file, $secret), file_get_contents($file)], [false, true, false, true, $plain]);
}
V::sealFile($file, $key['public']);
file_put_contents($file, 'x', FILE_APPEND);
$check('something added at the end of a sealed one', V::restoreFile($file, $secret), false);
unlink($file);

// a disk that stops answering half-way: PHP sees the end of the file
final class ShortDisk
{
    public static array $files = [];
    public $context;
    private string $path;
    private int $at = 0;
    public function stream_open($path, $mode) { $this->path = $path; if ($mode[0] === 'w') { self::$files[$path] = ''; } return isset(self::$files[$path]); }
    public function stream_read($n) { $part = substr(self::$files[$this->path], $this->at, min($n, max(0, 65536 - $this->at))); $this->at += strlen($part); return $part; }
    public function stream_write($data) { self::$files[$this->path] .= $data; return strlen($data); }
    public function stream_eof() { return $this->at >= min(65536, strlen(self::$files[$this->path])); }
    public function stream_stat() { return ['size' => strlen(self::$files[$this->path])]; }
    public function url_stat($path, $flags) { return isset(self::$files[$path]) ? ['size' => strlen(self::$files[$path]), 'mode' => 0100644] : false; }
    public function stream_flush() { return true; }
    public function stream_close() { }
    public function unlink($path) { unset(self::$files[$path]); return true; }
    public function rename($from, $to) { self::$files[$to] = self::$files[$from]; unset(self::$files[$from]); return true; }
}
stream_wrapper_register('short', ShortDisk::class);
ShortDisk::$files['short://cv'] = str_repeat('a', 100000);
$check('a file read only in part is left as it was', [V::sealFile('short://cv', $key['public']), ShortDisk::$files], [false, ['short://cv' => str_repeat('a', 100000)]]);

foreach (['First name' => true, 'Last name' => true, 'Imię' => true, 'Imię i nazwisko' => true, 'Surname' => true, 'Company name' => false, 'Nazwa firmy' => false,
    'Username' => false, 'Email' => false, 'Address' => false] as $title => $is) {
    $check("a name? $title", V::isName($title), $is);
}
$check('a name', V::mask('Łucja Kowalska-Nowak', true), 'Ł***** K*****');
$check('a mask again is the same', V::mask('Ł***** K*****', true), 'Ł***** K*****');
$check('HTML in a name', V::mask('<b>&lt;Jan</b>', true), '*****');
$check('a text typed as a name', V::mask('proszę o kontakt pod numerem 600', true), '*****');
$check('anything else', V::mask('jan@example.com', false), '*****');
$check('an e-mail masked is no address', filter_var(V::mask('jan@example.com', false), FILTER_VALIDATE_EMAIL), false);

$json = json_encode([
    ['title' => 'Imię', 'message' => 'Jan', 'type' => 'input', 'field_id' => 1], ['title' => 'Email', 'message' => 'jan@example.com', 'type' => 'input', 'field_id' => 2],
    ['title' => 'Suma', 'message' => '{"total":120}', 'type' => 'total', 'field_id' => 3], ['title' => 'Payment Id', 'message' => 'PAY-1', 'type' => 'input'],
    ['title' => 'Podpis', 'message' => 'images/x.jpg', 'type' => 'signature', 'field_id' => 4], ['title' => 'Uwagi', 'message' => '', 'type' => 'textarea', 'field_id' => 5],
]);
$check('a submission masked, amounts and payment kept', array_column(json_decode(V::maskForm($json), true), 'message'),
    ['J*****', '*****', '{"total":120}', 'PAY-1', 'images/x.jpg', '']);
$check('an old submission masked in its format', V::maskForm('Name|-_-|Jan Nowak|-_-|input_-_Email|-_-|a@b.pl|-_-|email_-_'),
    'Name|-_-|J***** N*****|-_-|input_-_Email|-_-|*****|-_-|email_-_');
$typed = json_encode([['title' => 'Email', 'message' => 'jan@example.com', 'type' => 'input', 'field_id' => 1], ['title' => 'Uwagi', 'message' => 'a|-_-|b_-_c', 'type' => 'textarea', 'field_id' => 2]]);
$check('the old separators typed in an answer', array_column(json_decode(V::maskForm($typed), true) ?? [], 'message'), ['*****', '*****']);
$check('the name of a file of an old submission', V::maskForm('CV|-_-|CV Jan Nowak.txt|-_-|upload_-_'), 'CV|-_-|*****.txt|-_-|upload_-_');
$check('the separators typed in an answer of an old one', V::maskForm('Uwagi|-_-|tekst_-_Jan Kowalski PESEL 1_-_koniec|-_-|textarea_-_Name|-_-|Jan|-_-|input_-_'), 'Uwagi|-_-|*****|-_-|textarea_-_Name|-_-|J*****|-_-|input_-_');
$check('an old one cut short', V::maskForm('Email|-_-|a@b.pl|-_-|email_-_Uwagi|-_-|Jan Kowalski'), 'Email|-_-|*****|-_-|email_-_|-_-|*****|-_-|');
$check('names of files', array_map([V::class, 'maskFile'], ['CV Jan.PDF', 'Jan.Kowalski', 'cv.Jan_Nowak', 'cv.Jan', 'cv', '*****.pdf']), ['*****.PDF', '*****', '*****', '*****', '*****', '*****.pdf']);
$check('a message masked again is the same', [V::maskForm(V::maskForm($typed)), V::maskForm('CV|-_-|*****.txt|-_-|upload_-_')], [V::maskForm($typed), 'CV|-_-|*****.txt|-_-|upload_-_']);
$check('what is neither is not touched', V::maskForm('plain text'), null);

echo $fail ? "$fail FAILED\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
