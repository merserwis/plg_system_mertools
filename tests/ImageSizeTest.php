<?php

/**
 * ImageSize's cache: kept as JSON, or as PHP where OPcache holds it (the test runs itself again with OPcache on).
 */

\define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/ImageSize.php';

use Merserwis\Plugin\System\MerTools\Tool\ImageSize;

$fail  = 0;
$check = function (string $name, $got, $want) use (&$fail) {
    if ($got === $want) {
        echo "OK   $name\n";
    } else {
        $fail++;
        echo "FAIL $name\n  got:  " . var_export($got, true) . "\n  want: " . var_export($want, true) . "\n";
    }
};
$opcache = filter_var(ini_get('opcache.enable_cli'), FILTER_VALIDATE_BOOL);
$tag     = $opcache ? 'OPcache on' : 'OPcache off';
$root    = sys_get_temp_dir() . '/mt-isz-' . getmypid();
@mkdir($root . '/images', 0777, true);
// the header of a PNG of 30 × 20 is all getimagesize() reads (no GD needed)
file_put_contents($root . '/images/a.png', "\x89PNG\r\n\x1a\n" . pack('N', 13) . 'IHDR' . pack('NN', 30, 20) . "\x08\x02\0\0\0" . pack('N', 0));
$json = $root . '/sizes.json';
$php  = $root . '/sizes.php';
// a cache of before OPcache: read when off, left for the PHP one when on
file_put_contents($json, json_encode([$root . '/images/a.png' => [11, 22, filemtime($root . '/images/a.png'), 1]]));

$sizes = new ImageSize($root, 'https://x.pl', '', $json);
$check("$tag: the size", $sizes->get('/images/a.png'), $opcache ? [30, 20] : [11, 22]);
$sizes->save();
$check("$tag: its file", [is_file($json), is_file($php)], $opcache ? [false, true] : [true, false]);
// what the next page view reads is the cache, not the picture: changed by hand in the file
if ($opcache) {
    file_put_contents($php, "<?php\nreturn " . var_export([$root . '/images/a.png' => [7, 8, filemtime($root . '/images/a.png'), 1]], true) . ";\n");
    opcache_invalidate($php, true);
}
$check("$tag: read from the cache", (new ImageSize($root, 'https://x.pl', '', $json))->get('/images/a.png'), $opcache ? [7, 8] : [11, 22]);
$check("$tag: a name with a quote kept", (function () use ($root, $json) {
    copy($root . '/images/a.png', $root . "/images/it's.png");
    $s = new ImageSize($root, 'https://x.pl', '', $json);
    $s->get("/images/it's.png");
    $s->save();

    return (new ImageSize($root, 'https://x.pl', '', $json))->get("/images/it's.png");
})(), [30, 20]);
array_map('unlink', glob($root . '/images/*'));
array_map('unlink', glob($root . '/*.*'));
rmdir($root . '/images');
rmdir($root);

if (!$opcache) {
    passthru(escapeshellarg(PHP_BINARY) . ' -d opcache.enable_cli=1 -d opcache.file_update_protection=0 ' . escapeshellarg(__FILE__), $code);
    $fail += $code;
}
echo $fail ? "FAILED: $fail\n" : ($opcache ? '' : "ALL PASS\n");
exit($fail ? 1 : 0);
