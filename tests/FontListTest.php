<?php

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/FontList.php';

use Merserwis\Plugin\System\MerTools\Tool\FontList;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-70s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . var_export($got, true) . ' exp=' . var_export($exp, true));
};

$keys = fn (array $a) => array_map('strval', array_keys($a));
$check('styles: Google\'s variants as Gridbox\'s', $keys(FontList::styles(['100', 'regular', 'italic', '700italic', 'bogus', '7000'])), ['100', '400', '400i', '700i']);

$google = ['Noto+Serif+Display' => FontList::styles(['regular', '700', 'italic']), 'Josefin+Sans' => FontList::styles(['300', 'regular']), 'Roboto' => FontList::styles(['300', 'regular'])];
$read   = 0;
$known  = function () use ($google, &$read) {
    $read++;

    return $google;
};
$library = ['Roboto' => ['300' => true, '400' => true]];
$lists   = [
    '{"Noto+Serif+Display":["400","400i","900"],"Roboto":["300"]}',  // 900: not a style Google has of it
    '{"Josefin+Sans":["300"],"Noto+Serif+Display":["400"]}',          // a font again: once
    '{"My+Uploaded+Font":["400"]}',                                   // not Google's (an uploaded font): not added
    '{"Bad\' OR 1":["400"],"Roboto":["<b>"]}',                       // not a font's name, not a style
    '[]', '', 'null', '{"Josefin+Sans":"300"}',
];
$check('missing: Google\'s fonts the library lacks, each once, in the order found', FontList::missing($lists, $library, $known),
    [['Noto+Serif+Display', '400'], ['Noto+Serif+Display', '400i'], ['Josefin+Sans', '300']]);
$check('…Google\'s list read once', $read, 1);
$read = 0;
$check('nothing missing: nothing', FontList::missing(['{"Roboto":["300","400"]}', '[]'], $library, $known), []);
$check('…and Google\'s list not read', $read, 0);

$file = tempnam(sys_get_temp_dir(), 'fl');
file_put_contents($file, json_encode([['family' => 'Noto Serif Display', 'variants' => ['regular', '700italic']], ['family' => 'X'], 'junk']));
$check('google: font.json as font with "+" => styles', array_map($keys, FontList::google($file)), ['Noto+Serif+Display' => ['400', '700i']]);
unlink($file);
$check('google: no file, no fonts', FontList::google('/nonexistent/font.json'), []);

echo $fail ? "FAILED: $fail\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
