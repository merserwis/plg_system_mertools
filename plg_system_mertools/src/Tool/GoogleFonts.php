<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Google Fonts served by the site itself: the style sheet of fonts.googleapis.com that Gridbox links (the fonts of
 * the pages, the theme and its library, one <link>) is asked from Google once by the server, with its font files
 * from fonts.gstatic.com, and kept in media/mertools-fonts; the page links the kept copy, so a visitor's browser
 * never asks Google (their IP address is not sent there) and needs no connection to two more servers. A style
 * sheet that cannot be had whole (Google not reached, out of the time of this request) leaves the page's link as it
 * was: the fonts are never lost; a failure is tried again after an hour, a set begun is finished by the next view.
 */

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

final class GoogleFonts
{
    public const DIR = 'media/mertools-fonts';

    /** a style sheet Google did not give (or gave in a form not understood) is asked again after */
    public const RETRY = 3600;

    /** Google gives WOFF2 only to a browser that reads it: the style sheet is asked as a current Chrome */
    public const AGENT = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private const MAX_CSS = 1048576;

    private const MAX_FONT = 5242880;

    private const MAX_FILES = 400;

    private const FONT = '#^https://fonts\.gstatic\.com/(?!.*\.\.)[A-Za-z0-9._~/-]+\.(woff2|woff|ttf|otf)$#';

    private const MAGIC = ['woff2' => ['wOF2'], 'woff' => ['wOFF'], 'ttf' => ["\0\1\0\0", 'true'], 'otf' => ['OTTO', "\0\1\0\0"]];

    /**
     * @param string   $root     the site's folder
     * @param string   $path     the site's path in addresses (Uri::root(true): '' or '/sub')
     * @param callable(string $url, string $agent, int $timeout): ?string $fetch the body of a 200 answer, null otherwise
     * @param float    $deadline microtime by which this request stops asking Google
     */
    /**
     * A link left to Google that a later view can still replace (out of time, another request downloading the set):
     * a page with it is not kept in the page cache, which would serve it for hours without asking again.
     */
    public bool $pending = false;

    public function __construct(private string $root, private string $path, private $fetch, private float $deadline, private ?int $now = null)
    {
    }

    /**
     * The page with its links to Google's style sheets pointing at the kept copies; the hints to connect to Google
     * early (preconnect, dns-prefetch) go when no link to Google is left.
     */
    public function page(string $html): string
    {
        if (stripos($html, 'fonts.googleapis.com') === false) {
            return $html;
        }
        $left = false;
        $html = (string) preg_replace_callback('#<link\b[^>]*>#i', function (array $m) use (&$left): string {
            if (!preg_match('#\shref\s*=\s*(["\'])((?:https?:)?//fonts\.googleapis\.com/css2?\?[^"\']*)\1#i', $m[0], $h, PREG_OFFSET_CAPTURE)) {
                return $m[0];
            }
            $local = $this->local(html_entity_decode($h[2][0], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($local === null) {
                $left = true;

                return $m[0];
            }

            return substr_replace($m[0], htmlspecialchars($local, ENT_QUOTES, 'UTF-8'), $h[2][1], \strlen($h[2][0]));
        }, $html);
        if (!$left) {
            $html = (string) preg_replace('#<link\b(?=[^>]*\srel\s*=\s*["\']?(?:preconnect|dns-prefetch)\b)(?=[^>]*\shref\s*=\s*["\']?(?:https?:)?//fonts\.(?:googleapis|gstatic)\.com/?["\'\s>])[^>]*>\s*#i', '', $html);
        }

        return $html;
    }

    /** The address of the kept copy of a style sheet of Google ($url as in the page, entities decoded), or null */
    public function local(string $url): ?string
    {
        $url = preg_replace('#^(?:https?:)?//#i', 'https://', trim($url));
        if (!preg_match('#^https://fonts\.googleapis\.com/css2?\?[^\s<>"\']+$#i', $url)) {
            return null;
        }
        $dir  = $this->root . '/' . self::DIR;
        $key  = substr(sha1($url), 0, 20);
        $css  = $dir . '/' . $key . '.css';
        $link = $this->path . '/' . self::DIR . '/' . $key . '.css';
        if (is_file($css)) {
            return $link;
        }
        $failed = $dir . '/' . $key . '.failed';
        $now    = $this->now ?? time();
        if ((is_file($failed) && (int) @filemtime($failed) > $now - self::RETRY) || !$this->ready($dir)) {
            return null;
        }
        // one request asks Google for a set: the others keep Google's link meanwhile (not kept, see $pending)
        $lock = @fopen($dir . '/' . $key . '.lock', 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            $lock && fclose($lock);
            $this->pending = true;

            return null;
        }
        try {
            // made by the request that held the lock until now
            clearstatcache(true, $css);
            if (is_file($css)) {
                return $link;
            }
            $body = $this->ask($url);
            $done = $body === null ? null : ($body === false ? false : $this->keep($body, $dir));
            if ($done === false) {
                // out of time: the files kept so far stay, the next view goes on
                $this->pending = true;

                return null;
            }
            if ($done === null) {
                @touch($failed, $now);

                return null;
            }
            @unlink($failed);

            return self::write($css, $done) ? $link : null;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /**
     * The style sheet with its fonts kept beside it (their addresses made the kept files'), null when Google's
     * answer is not one understood (a font somewhere else, too many, not a font), false when the time ran out.
     */
    private function keep(string $body, string $dir): string|false|null
    {
        if (\strlen($body) > self::MAX_CSS || stripos($body, '@font-face') === false) {
            return null;
        }
        // every address of the answer must be a font of Google's: one left pointing elsewhere would still ask Google
        // (or anybody) for it; @import is not followed
        if (stripos($body, '@import') !== false || !preg_match_all('#url\(\s*([\'"]?)([^\'")]*)\1\s*\)#i', $body, $all, PREG_SET_ORDER)
            || \count($all) !== substr_count(strtolower($body), 'url(')) {
            return null;
        }
        $names = [];
        foreach ($all as $u) {
            if (!preg_match(self::FONT, $u[2], $f)) {
                return null;
            }
            $names[$u[2]] = substr(sha1($u[2]), 0, 20) . '.' . $f[1];
        }
        if (\count($names) > self::MAX_FILES) {
            return null;
        }
        foreach ($names as $url => $name) {
            $file = $dir . '/' . $name;
            if (is_file($file)) {
                continue;
            }
            $font = $this->ask($url);
            if ($font === false) {
                return false;
            }
            if ($font === null || \strlen($font) > self::MAX_FONT || !self::isFont($font, pathinfo($name, PATHINFO_EXTENSION))
                || !self::write($file, $font)) {
                return null;
            }
        }

        return (string) preg_replace_callback('#url\(\s*([\'"]?)([^\'")]*)\1\s*\)#i', fn (array $u) => 'url(' . $names[$u[2]] . ')', $body);
    }

    /** the body of a 200 answer, null for no such answer, false when the time of this request is over */
    private function ask(string $url): string|false|null
    {
        $left = (int) floor($this->deadline - microtime(true));
        if ($left < 1) {
            return false;
        }

        return ($this->fetch)($url, self::AGENT, min(5, $left));
    }

    public static function isFont(string $data, string $ext): bool
    {
        foreach (self::MAGIC[$ext] ?? [] as $magic) {
            if (str_starts_with($data, $magic)) {
                return true;
            }
        }

        return false;
    }

    /** the folder made, with the type of its fonts told to Apache (an older mime.types does not know WOFF2) */
    private function ready(string $dir): bool
    {
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            return false;
        }
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "<IfModule mod_mime.c>\nAddType font/woff2 .woff2\nAddType font/woff .woff\n</IfModule>\n");
        }

        return true;
    }

    /** written whole or not at all: another request may read it at the same moment */
    private static function write(string $file, string $data): bool
    {
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $data) !== \strlen($data) || !@rename($tmp, $file)) {
            @unlink($tmp);

            return false;
        }

        return true;
    }
}
