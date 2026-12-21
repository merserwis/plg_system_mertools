<?php

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

/**
 * The pictures of a layout carried from another site (the editor's export and import of a layout): each written
 * under images/ at the path it had there, the same file reused, another file of that name kept and this one
 * written next to it (name-1.jpg…). Only pictures (by their bytes, not their names): no SVG, which can hold a script.
 */
final class LayoutImages
{
    private const TYPES = ['jpg' => IMAGETYPE_JPEG, 'jpeg' => IMAGETYPE_JPEG, 'png' => IMAGETYPE_PNG, 'gif' => IMAGETYPE_GIF,
        'webp' => IMAGETYPE_WEBP, 'avif' => IMAGETYPE_AVIF];

    /** "images/a/b.jpg" as it may be written: under images/, no "..", a picture's extension; else null */
    public static function path(string $path): ?string
    {
        $path = ltrim(rawurldecode(trim($path)), '/');
        if (!preg_match('#^images/(?:[^/\\\\\x00-\x1f:*?"<>|]+/)*[^/\\\\\x00-\x1f:*?"<>|]+\.([a-z0-9]+)$#i', $path, $m)
            || !isset(self::TYPES[strtolower($m[1])]) || preg_match('#(^|/)\.\.?(/|$)#', $path)) {
            return null;
        }

        return $path;
    }

    /**
     * The path the picture is at on this site once written: $path itself, or the same name with -1, -2… when
     * another file holds it. null: not a picture of its extension, or not writable.
     */
    public static function save(string $root, string $path, string $bytes): ?string
    {
        $path = self::path($path);
        $info = $bytes === '' ? false : @getimagesizefromstring($bytes);
        if ($path === null || !$info || $info[2] !== self::TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))]) {
            return null;
        }
        // the folder as it really is (a link in images/ to another place): still under images/, before anything is made
        $images = realpath($root . '/images');
        $inside = fn (string $dir): bool => ($real = realpath($dir)) !== false && $images !== false
            && ($real === $images || str_starts_with($real, $images . DIRECTORY_SEPARATOR));
        $dir    = \dirname($root . '/' . $path);
        for ($up = $dir; !file_exists($up); $up = \dirname($up));
        if (!$inside($up) || (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) || !$inside($dir)) {
            return null;
        }
        $dot  = strrpos($path, '.');
        $hash = md5($bytes);
        for ($n = 0; $n < 100; $n++) {
            $try  = $n ? substr($path, 0, $dot) . '-' . $n . substr($path, $dot) : $path;
            $file = $root . '/' . $try;
            if (is_file($file) || is_link($file)) {
                if (!is_link($file) && md5_file($file) === $hash) {
                    return $try;
                }
                continue;
            }
            // made only if it is not there (another import may write the same name at this moment)
            $fh = @fopen($file, 'xb');
            if ($fh === false) {
                if (file_exists($file)) {
                    $n--;
                    continue;
                }

                return null;
            }
            $ok = fwrite($fh, $bytes) === \strlen($bytes);
            fclose($fh);
            if (!$ok) {
                @unlink($file);
            }

            return $ok ? $try : null;
        }

        return null;
    }
}
