<?php

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Feature/Feature.php';
require __DIR__ . '/../plg_system_mertools/src/Feature/GridboxStyles.php';

use Merserwis\Plugin\System\MerTools\Feature\GridboxStyles;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-70s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . var_export($got, true) . ' exp=' . var_export($exp, true));
};

$check('stale: made before the installation', GridboxStyles::stale(200, 100), true);
$check('stale: made after it', GridboxStyles::stale(100, 200), false);
$check('stale: a time unknown', GridboxStyles::stale(false, 100) || GridboxStyles::stale(100, false), false);

$old  = '2025-03-01-10-00-00';
$new  = '2026-12-11-10-00-00';
$html = '<link href="/components/com_gridbox/assets/css/storage/style-12.css?' . $old . '" rel="stylesheet">'
    . '<link href="/components/com_gridbox/assets/css/storage/post-4.css?' . $old . '" rel="stylesheet">'
    . '<link href="/components/com_gridbox/assets/css/storage/style-123.css?' . $old . '" rel="stylesheet">'
    . '<link href="/templates/gridbox/css/storage/style-12.css?' . $old . '" rel="stylesheet">'
    . '<link href="/components/com_gridbox/assets/css/storage/style-12.css?' . $old . '1" rel="stylesheet">';
$want = str_replace(['style-12.css?' . $old . '"', 'post-4.css?' . $old], ['style-12.css?' . $new . '"', 'post-4.css?' . $new], $html);
$want = str_replace('/templates/gridbox/css/storage/style-12.css?' . $new, '/templates/gridbox/css/storage/style-12.css?' . $old, $want);
$check('readdress: the page\'s and its app\'s, not another page\'s, not the theme\'s', GridboxStyles::readdress($html, 'page', 12, $old, $new), $want);
$check('readdress: no new time, nothing changed', GridboxStyles::readdress($html, 'page', 12, $old, ''), $html);
$sys = '<link href="/templates/gridbox/css/storage/system-page-7.css?' . $old . '"><link href="/templates/gridbox/css/storage/system-page-70.css?' . $old . '">';
$check('readdress: a system page, not another', GridboxStyles::readdress($sys, 'system', 7, $old, $new), str_replace('system-page-7.css?' . $old, 'system-page-7.css?' . $new, $sys));
$blog = '<link href="/components/com_gridbox/assets/css/storage/app-4.css?' . $old . '&x=1"><link href="/components/com_gridbox/assets/css/storage/style-4.css?' . $old . '">';
$check('readdress: a blog\'s app-<id>.css, not a page of the same number', GridboxStyles::readdress($blog, 'blog', 4, $old, $new), str_replace('app-4.css?' . $old, 'app-4.css?' . $new, $blog));
$bare = '<link href="/templates/gridbox/css/storage/system-page-3.css" rel="stylesheet"><a href="/templates/gridbox/css/storage/system-page-3.css.map">';
$check('readdress: an address without a time gets the new one', GridboxStyles::readdress($bare, 'system', 3, '', $new), str_replace('system-page-3.css"', 'system-page-3.css?' . $new . '"', $bare));
$check('readdress: a view unknown, nothing changed', GridboxStyles::readdress($html, 'menu', 12, $old, $new), $html);

echo $fail ? "FAILED: $fail\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
