<?php

// Gridbox 2's Content Slider (a page saved by Gridbox 2's editor: integration/fixtures/content-slider-g2.json) read and
// turned into Gridbox 3's Content Carousel (its defaults: fixtures/g3-*.json)

define('_JEXEC', 1);
require __DIR__ . '/../com_mertools/admin/src/Helper/SliderCarousel.php';

use Merserwis\Component\MerTools\Administrator\Helper\SliderCarousel;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-70s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . var_export($got, true) . ' exp=' . var_export($exp, true));
};

$fx       = json_decode(file_get_contents(__DIR__ . '/integration/fixtures/content-slider-g2.json'));
$items    = json_decode($fx->style);
$carousel = json_decode(file_get_contents(__DIR__ . '/fixtures/g3-content-carousel.json'));
$section  = json_decode(file_get_contents(__DIR__ . '/fixtures/g3-section.json'));
$sid      = '';
foreach ($items as $key => $item) {
    if (($item->type ?? '') === 'content-slider') {
        $sid = $key;
    }
}

// what the slides hold
$read = SliderCarousel::read($fx->params, $items);
$check('read: one slider, its id', [\count($read), $read[0]['id'] ?? null], [1, $sid]);
$slides = $read[0]['slides'];
$check('read: two slides with their titles', array_column($slides, 'title'), ['Slide 1', 'Slide 2']);
$check('read: their background pictures', array_column($slides, 'image'), ['images/joomla_black.png', 'images/powered_by.png']);
$check('read: the link of the first', $slides[0]['link'], '/mt-first-slide');
$check('read: the first slide\'s text', array_map(fn ($b) => [$b['type'], $b['text']], $slides[0]['blocks']), [['text', 'MT first slide text']]);
$check('read: the second slide\'s text and button with its link', [$slides[1]['blocks'][0]['text'], $slides[1]['blocks'][1]['type'], $slides[1]['blocks'][1]['links']],
    ['MT second slide text', 'button', ['/mt-second-slide']]);
$check('read: nothing of the editor (no "Add New Plugin")', str_contains(json_encode($read), 'Add New Plugin'), false);

// the slider turned
$time = 1800000000000;
$out  = SliderCarousel::convert($fx->params, $items, $carousel, $section, $time);
$html = $out['html'];
$new  = $out['items'];
$check('convert: the slider done, none failed', [$out['done'], $out['failed']], [[$sid], []]);
$check('convert: no slider left in the HTML or the settings', [str_contains($html, 'content-slider'), str_contains(json_encode($new), 'content-slider')], [false, false]);
$check('convert: the carousel in its place, with the slider\'s id', preg_match('#<div class="ba-item-content-carousel [^"]*" id="' . $sid . '">#', $html), 1);
$check('convert: its settings', [$new->$sid->type, $new->$sid->desktop->view->height, $new->$sid->desktop->gap, (array) $new->$sid->desktop->slideset],
    ['content-carousel', 480, 0, ['delay' => 4000, 'mode' => 'set', 'count' => 1, 'pause' => true, 'autoplay' => true]]);
$check('convert: the slides\' titles', json_encode($new->$sid->desktop->slides), '{"1":{"title":"Slide 1"},"2":{"title":"Slide 2"}}');
$check('convert: the slider\'s margin kept', json_encode($new->$sid->desktop->margin->default), json_encode($items->$sid->desktop->margin->default));
$check('convert: two slides, each a section with an id of its own', preg_match_all('#<div class="ba-carousel-item"><div class="ba-wrapper tabs-content-wrapper[^"]*"><div class="ba-section ba-border ba-shadow" id="(item-\d+)">#', $html, $m), 2);
[$s1, $s2] = $m[1];
$check('convert: new ids from the time given', [$s1, $s2], ['item-' . $time, 'item-' . ($time + 1)]);
$check('convert: the sections\' backgrounds, as Gridbox 3 reads them', [$new->$s1->desktop->background->type, $new->$s1->desktop->{'background-states'}->default->image,
    $new->$s2->desktop->{'background-states'}->default->image], ['image', 'images/joomla_black.png', 'images/powered_by.png']);
$check('convert: the second slide\'s overlay', [$new->$s2->desktop->{'overlay-states'}->default->type, $new->$s2->desktop->{'overlay-states'}->default->color], ['color', 'rgba(255, 0, 0, 0.5)']);
$check('convert: a section without padding of its own, of type section', [$new->$s1->type, $new->$s1->desktop->padding->default->top], ['section', '0']);
$check('convert: the section as high as the slider (its background fills the slide)', [$new->$s1->desktop->view->height, $new->$s2->desktop->full->fullscreen], [480, false]);
$full = json_decode($fx->style);
$full->$sid->desktop->view->fullscreen = true;
$full->$sid->tablet->view = (object) ['height' => 300];
$f = SliderCarousel::convert($fx->params, $full, $carousel, $section, $time)['items'];
$check('convert: a full screen slider: full screen sections; a height at a breakpoint', [$f->{'item-' . $time}->desktop->full->fullscreen, $f->{'item-' . $time}->tablet->view->height,
    $f->$sid->tablet->view->height], [true, 300, 300]);
$order = [strpos($html, 'MT first slide text'), strpos($html, 'id="' . $s2 . '"'), strpos($html, 'MT second slide text'), strpos($html, 'mt-second-slide')];
$check('convert: each slide\'s rows in its section, in order', $order === array_values(array_filter($order)) && $order == (function ($o) { sort($o); return $o; })($order), true);
$check('convert: the rows\' settings kept', array_values(array_filter(array_keys((array) $items), fn ($k) => ($items->$k->type ?? '') === 'row'))
    === array_values(array_filter(array_keys((array) $new), fn ($k) => ($new->$k->type ?? '') === 'row')), true);
$check('convert: the dots and arrows', [substr_count($html, 'data-ind="'), substr_count($html, 'ba-nav-icon ba-nav-')], [2, 2]);
$check('convert: what the carousel cannot keep', $out['lost'][$sid], [SliderCarousel::LOST_LINK, SliderCarousel::LOST_EFFECT]);
$start = strpos($fx->params, '<div class="ba-item-content-slider');
$check('convert: the page before the slider as it was', substr($html, 0, $start), substr($fx->params, 0, $start));
$tail = substr($fx->params, -200);
$check('convert: the page after it as it was', substr($html, -200), $tail);
$check('convert: the HTML balanced (divs)', preg_match_all('#<div\b#', $html) - substr_count($html, '</div>'), preg_match_all('#<div\b#', $fx->params) - substr_count($fx->params, '</div>'));
$check('convert: the carousel\'s settings not shared with the defaults', $carousel->desktop->gap, 20);

// a slider whose slides do not match its settings: left as it was
$broken = json_decode($fx->style);
unset($broken->$sid->slides->{'2'});
$bad = SliderCarousel::convert($fx->params, $broken, $carousel, $section, $time);
$check('convert: slides not matching the settings: left as they were', [$bad['done'], $bad['failed'], $bad['html'] === $fx->params], [[], [$sid], true]);

// a hidden slide is dropped, the others kept; a page without a slider unchanged
$hidden = json_decode($fx->style);
$hidden->$sid->slides->{'1'}->unpublish = true;
$h = SliderCarousel::convert($fx->params, $hidden, $carousel, $section, $time);
$check('convert: a hidden slide left out (and named)', [str_contains($h['html'], 'MT first slide text'), str_contains($h['html'], 'MT second slide text'),
    \in_array(SliderCarousel::LOST_HIDDEN, $h['lost'][$sid], true), json_encode($h['items']->$sid->desktop->slides)], [false, true, true, '{"1":{"title":"Slide 2"}}']);
// a "<div" or "</div>" that is no tag (a comment, a script, an attribute's value) does not move where the slider ends
$noise = str_replace('<p>MT first slide text</p>', '<p data-x="a <div> b">MT first slide text</p><!-- <div> --><script>var s = "</div></li>";</script>',
    $fx->params);
$n = SliderCarousel::convert($noise, $items, $carousel, $section, $time);
$check('convert: tags in a comment, script or attribute: the slider done', [$n['done'], $n['failed']], [[$sid], []]);
$check('convert: ... the page after it as it was', substr($n['html'], -200), $tail);
$check('convert: ... the comment and the script kept in the first slide, before the second', [strpos($n['html'], '<!-- <div> -->') < strpos($n['html'], 'id="' . $s2 . '"'),
    str_contains($n['html'], '<script>var s = "</div></li>";</script>')], [true, true]);
$check('convert: ... both slides read', array_column(SliderCarousel::read($noise, $items)[0]['slides'], 'title'), ['Slide 1', 'Slide 2']);
$none = SliderCarousel::convert('<div class="ba-item-text ba-item" id="item-1"></div>', (object) [], $carousel, $section, $time);
$check('convert: a page without a slider', [$none['done'], $none['html']], [[], '<div class="ba-item-text ba-item" id="item-1"></div>']);

echo $fail ? "FAILED: $fail\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
