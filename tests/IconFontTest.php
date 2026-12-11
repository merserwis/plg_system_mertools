<?php

// Gridbox 2's icon fonts (MerTools' copy, media/icons) read as SVG: the packs, a class found, the outlines where the
// fonts have them (their bounds as fontTools reads them), a contour of off-curve points only (a circle) begun right.
// How the SVG looks against the font, every icon: integration/icon-fonts.test.js

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/IconFont.php';

use Merserwis\Plugin\System\MerTools\Tool\IconFont;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-70s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . var_export($got, true) . ' exp=' . var_export($exp, true));
};

$fonts = new IconFont(__DIR__ . '/../plg_system_mertools/media/icons');

// the packs: every class of the stylesheet the font draws (Font Awesome's stylesheet names the icons of all three)
$counts = [];
foreach (array_keys(IconFont::PACKS) as $pack) {
    $counts[$pack] = \count($fonts->pack($pack));
}
$check('packs: how many icons each', $counts, ['fas' => 936, 'far' => 151, 'fab' => 426, 'flaticon' => 379, 'zmdi' => 886]);
$first = $fonts->pack('flaticon')[0];
$check('pack: an icon with its name and class', [$first['name'], $first['class']], ['flaticon-add.svg', 'flaticon-add']);

// a class attribute
$phone = $fonts->find('fas fa-phone');
$check('find: Font Awesome solid', [$phone['pack'], $phone['name'], $phone['class'], $phone['rest']], ['fas', 'fas-fa-phone.svg', 'fas fa-phone', '']);
$yt = $fonts->find(' fab  fa-youtube ba-btn-transition ');
$check('find: the other classes kept apart', [$yt['pack'], $yt['rest']], ['fab', 'ba-btn-transition']);
$check('find: fa is the solid style', $fonts->find('fa fa-heart')['name'] ?? null, 'fas-fa-heart.svg');
$check('find: regular without the glyph: the solid one', $fonts->find('far fa-cart-plus')['name'] ?? null, 'fas-fa-cart-plus.svg');
$check('find: Flaticon', $fonts->find('flaticon-checked')['name'] ?? null, 'flaticon-checked.svg');
$check('find: Material, its name without the doubled prefix', $fonts->find('zmdi zmdi-chevron-down')['name'] ?? null, 'zmdi-chevron-down.svg');
$check('find: zmdi- without zmdi is no icon', $fonts->find('zmdi-chevron-down'), null);
$check('find: a class the fonts do not have', $fonts->find('fas fa-not-an-icon'), null);
$check('find: no icon class', $fonts->find('ba-btn-transition'), null);
$check('svg: a pack that is not there', $fonts->svg('nope', 'heart'), null);

// the SVG: the em high, as wide as the glyph's advance, baseline at the ascent (448 of 512)
$box = function (string $svg): array {
    preg_match('/viewBox="([^"]+)" width="([^"]+)" height="([^"]+)"/', $svg, $m);
    preg_match('/ d="([^"]+)"/', $svg, $d);
    preg_match_all('/(-?[\d.]+) (-?[\d.]+)/', $d[1], $p);
    $x = array_map('floatval', $p[1]);
    $y = array_map('floatval', $p[2]);

    return [$m[1], $m[2], $m[3], min($x), max($x), min($y), max($y)];
};
// bounds of the glyphs' points as fontTools gives them (their coordinates: x, 448 - y)
$check('svg: fas fa-phone', $box($fonts->svg('fas', 'phone')), ['0 0 512 512', '1em', '1em', -4.0, 512.0, -4.0, 512.0]);
$check('svg: flaticon-checked', $box($fonts->svg('flaticon', 'checked')), ['0 0 512 512', '1em', '1em', 0.0, 512.0, 0.0, 512.0]);
$check('svg: zmdi chevron-down, half as wide', $box($fonts->svg('zmdi', 'chevron-down')), ['0 0 256 512', '0.5em', '1em', 0.0, 256.0, 183.0, 341.0]);
$check('svg: far circle', $box($fonts->svg('far', 'circle')), ['0 0 512 512', '1em', '1em', 8.0, 504.0, 8.0, 504.0]);
$svg = $fonts->svg('fas', 'phone');
$check('svg: in the colour of the text, hidden from screen readers', [str_contains($svg, 'fill="currentColor"'), str_contains($svg, 'aria-hidden="true"')], [true, true]);

// a circle of off-curve points only: begun halfway between the last point and the first, so its curves follow the
// points in their order (begun elsewhere, a quarter of the ring was drawn across)
preg_match('/ d="M(-?[\d.]+) (-?[\d.]+)Q/', $fonts->svg('far', 'circle'), $start);
$check('svg: far circle begins on its ring (248 from its middle)', (int) round(hypot((float) $start[1] - 256, (float) $start[2] - 256)), 248);

// a TrueType font read as well as a WOFF one
$check('read: not a font', IconFont::read(__FILE__), null);

echo $fail ? "FAILED: $fail\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
