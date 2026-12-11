<?php

// A page of Gridbox 2 with icons of its fonts (as Gridbox 2's editor saves them) turned into SVG (IconSvg::convert):
// the icons of the page's elements in the HTML and the settings, the editor's own parts and what is no icon left alone

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/IconFont.php';
require __DIR__ . '/../com_mertools/admin/src/Helper/SliderCarousel.php';
require __DIR__ . '/../com_mertools/admin/src/Helper/IconSvg.php';

use Merserwis\Component\MerTools\Administrator\Helper\IconSvg;
use Merserwis\Plugin\System\MerTools\Tool\IconFont;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-70s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . var_export($got, true) . ' exp=' . var_export($exp, true));
};

$fonts = new IconFont(__DIR__ . '/../plg_system_mertools/media/icons');
$find  = [$fonts, 'find'];
$svg   = fn (string $pack, string $key) => $fonts->svg($pack, $key);

$toolbar = '<div class="ba-edit-item"><span class="ba-edit-wrapper"><i class="zmdi zmdi-edit edit-item"></i><i class="zmdi zmdi-settings"></i></span></div>';
$html = '<div class="ba-section" id="item-1">' . $toolbar
    . '<div class="ba-item-icon ba-item" id="item-2"><div class="ba-icon-wrapper ba-border ba-shadow"> <i class="flaticon-checked" data-icon="flaticon-checked"></i> </div>' . $toolbar . '</div>'
    . '<div class="ba-item-icon-list ba-item" id="item-3"><ul><li><a href="tel:1"><i class="fas fa-phone"></i><span>Call</span></a></li><li><i class="far fa-envelope"></i><span>Mail</span></li></ul></div>'
    . '<div class="ba-item-button ba-item" id="item-4"><a href="/x"><span>Go</span><i class=\'zmdi zmdi-chevron-right\'></i></a></div>'
    . '<div class="ba-item-social-icons ba-item" id="item-5"><a href="#"><i class="fab fa-youtube ba-btn-transition"></i></a></div>'
    . '<div class="ba-item-text ba-item" id="item-6"><p>Some <i>emphasis</i> and <i class="fas fa-not-an-icon"></i>.</p></div>'
    . '<div class="ba-item-custom-html ba-item" id="item-9"><i class="fas fa-phone" style="color:red;font-size:48px" role="img" aria-label="Telefon" title=\'say class="x"\'></i></div>'
    . '<script>var t = \'<i class="fas fa-phone"></i>\';</script>'
    . '<!-- <i class="fas fa-heart"></i> -->'
    . '<div class="empty-item"><span><i class="zmdi zmdi-plus-circle"></i></span></div>'
    . '<div class="ba-column-resizer"><span><i class="zmdi zmdi-more-vert"></i></span></div>'
    . '</div>';
$items = json_decode(json_encode([
    'item-2' => ['type' => 'icon', 'desktop' => ['icon' => ['size' => 48]]],
    'item-3' => ['type' => 'icon-list', 'list' => ['1' => ['title' => 'Call', 'icon' => 'fas fa-phone'], '2' => ['title' => 'Mail', 'icon' => 'far fa-envelope']], 'icon' => ['position' => '']],
    'item-4' => ['type' => 'button', 'icon' => ['icon' => 'zmdi zmdi-chevron-right', 'position' => '']],
    'item-5' => ['type' => 'social-icons', 'icons' => (object) ['0' => ['icon' => 'fab fa-youtube', 'link' => '#']]],
    'item-7' => ['type' => 'breadcrumbs', 'home-icon' => 'zmdi zmdi-home', 'separator-icon' => 'zmdi zmdi-caret-right'],
    'item-8' => ['type' => 'menu', 'items' => ['101' => ['icon' => 'fas fa-not-an-icon'], '102' => ['icon' => '']]],
]));
$before = json_encode($items);

$out = IconSvg::convert($html, $items, $find);
$new = $out['html'];

// the settings: two items of the icon list, the button, the social icon, the breadcrumbs' two (the Icon element's from the HTML)
$check('counts: 6 icons in the HTML, 6 in the settings', [$out['icons'], $out['settings']], [6, 6]);
$check('missing: the class the fonts do not have, once', $out['missing'], ['fas fa-not-an-icon']);
$check('HTML: the Icon element\'s icon is its SVG', str_contains($new, '<div class="ba-icon-wrapper ba-border ba-shadow"> ' . $svg('flaticon', 'checked') . ' </div>'), true);
$check('HTML: the icon list\'s icons in their places', str_contains($new, '<a href="tel:1">' . $svg('fas', 'phone') . '<span>Call</span>') && str_contains($new, '<li>' . $svg('far', 'envelope') . '<span>Mail</span>'), true);
$check('HTML: an attribute in single quotes', str_contains($new, '<span>Go</span>' . $svg('zmdi', 'chevron-right') . '</a>'), true);
$described = '<svg style="color:red;font-size:48px" role="img" aria-label="Telefon" title=\'say class="x"\'' . substr(str_replace(' aria-hidden="true"', '', $svg('fas', 'phone')), 4);
$check('HTML: the icon\'s other attributes on the SVG, described: not aria-hidden', str_contains($new, '<div class="ba-item-custom-html ba-item" id="item-9">' . $described . '</div>'), true);
$check('HTML: data-icon of Gridbox 2\'s Icon element dropped', str_contains($new, 'data-icon'), false);
$check('HTML: the other classes on the SVG', str_contains($new, '<a href="#"><svg class="ba-btn-transition" xmlns='), true);
$check('HTML: the editor\'s toolbars, Add New Plugin and the resizer as they were', substr_count($new, $toolbar) === 2
    && str_contains($new, '<i class="zmdi zmdi-plus-circle"></i>') && str_contains($new, '<i class="zmdi zmdi-more-vert"></i>'), true);
$check('HTML: <i> of a text and a class not in the fonts as they were', str_contains($new, '<p>Some <i>emphasis</i> and <i class="fas fa-not-an-icon"></i>.</p>'), true);
$check('HTML: a script and a comment as they were', str_contains($new, 'var t = \'<i class="fas fa-phone"></i>\';') && str_contains($new, '<!-- <i class="fas fa-heart"></i> -->'), true);
// everything but the icons byte for byte: the page with each SVG put back as the <i> it replaced
$back = str_replace(
    [$described, $svg('flaticon', 'checked'), $svg('fas', 'phone'), $svg('far', 'envelope'), $svg('zmdi', 'chevron-right'), '<svg class="ba-btn-transition"' . substr($svg('fab', 'youtube'), 4)],
    ['<i class="fas fa-phone" style="color:red;font-size:48px" role="img" aria-label="Telefon" title=\'say class="x"\'></i>', '<i class="flaticon-checked" data-icon="flaticon-checked"></i>', '<i class="fas fa-phone"></i>', '<i class="far fa-envelope"></i>', '<i class=\'zmdi zmdi-chevron-right\'></i>', '<i class="fab fa-youtube ba-btn-transition"></i>'],
    $new
);
$check('HTML: the rest of the page byte for byte', $back, $html);

$i = $out['items'];
$check('settings: the Icon element gets its SVG', [$i->{'item-2'}->svg->name ?? null, $i->{'item-2'}->svg->path ?? null], ['flaticon-checked.svg', $svg('flaticon', 'checked')]);
$check('settings: an icon list\'s items (icon emptied)', [$i->{'item-3'}->list->{'1'}->svg->name, $i->{'item-3'}->list->{'1'}->icon, $i->{'item-3'}->list->{'2'}->svg->name], ['fas-fa-phone.svg', '', 'far-fa-envelope.svg']);
$check('settings: icon.icon of a button: svg next to it, the class emptied, the position kept', [$i->{'item-4'}->svg->name, $i->{'item-4'}->icon->icon, $i->{'item-4'}->icon->position, isset($i->{'item-4'}->icon->svg)],
    ['zmdi-chevron-right.svg', '', '', false]);
$check('settings: a social icon', [$i->{'item-5'}->icons->{'0'}->svg->path, $i->{'item-5'}->icons->{'0'}->icon], [$svg('fab', 'youtube'), '']);
$check('settings: the breadcrumbs\' home and separator', [$i->{'item-7'}->svg->home->name, $i->{'item-7'}->svg->separator->name, $i->{'item-7'}->{'home-icon'}, $i->{'item-7'}->{'separator-icon'}],
    ['zmdi-home.svg', 'zmdi-caret-right.svg', '', '']);
$check('settings: a class the fonts do not have, and an empty icon, as they were', [$i->{'item-8'}->items->{'101'}->icon, isset($i->{'item-8'}->items->{'101'}->svg), isset($i->{'item-8'}->items->{'102'}->svg)],
    ['fas fa-not-an-icon', false, false]);
$check('settings: the icon list\'s icon options (no class) as they were', json_encode($i->{'item-3'}->icon), '{"position":""}');
$check('settings: the object given is not changed', json_encode($items), $before);

// again: nothing left to do
$again = IconSvg::convert($out['html'], $out['items'], $find);
$check('again: nothing more (the SVG stays as it is)', [$again['icons'], $again['settings'], $again['html'] === $out['html']], [0, 0, true]);

// looks: what is an icon class of the packs
$check('looks', array_map([IconSvg::class, 'looks'], ['fas fa-x', 'fa fa-x', 'zmdi zmdi-x', 'flaticon-x', 'zmdi-x', 'fa-x', 'ba-btn-transition', 'fab  fa-x extra']),
    [true, true, true, true, false, false, false, true]);

echo $fail ? "FAILED: $fail\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
