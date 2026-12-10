<?php

/**
 * @package     Merserwis.Component
 * @subpackage  com_mertools
 *
 * Gridbox 2's Content Slider in a page's HTML and settings (its "items"): the content of its slides read (for a
 * look at what the slides held), and the slider turned into Gridbox 3's Content Carousel with the same slides.
 *
 * A slider: div.ba-item-content-slider > .slideshow-wrapper > ul.ba-slideshow > .slideshow-content > li.item, each
 * slide a column (.ba-grid-column, no settings of its own) holding rows; the slide's background, overlay and link
 * in the slider's settings (slides.<n>.desktop, slides.<n>.link). A carousel, as Gridbox 3's editor makes it:
 * div.ba-item-content-carousel > .ba-carousel-wrapper > .ba-carousel-track > .ba-carousel-item > .ba-wrapper >
 * .ba-section > .ba-section-items holding the rows, then its dots and arrows; its slides' titles in
 * desktop.slides. Gridbox 3 makes no settings for a slide's section; one with the slide's background and overlay
 * (background-states / overlay-states, which Gridbox 3 reads) is added, and Gridbox 3 shows it and keeps it.
 *
 * The HTML is cut where the elements begin and end (their tags counted), so the rest of the page stays as it was,
 * byte for byte; the rows move as they are (Gridbox 3 reads Gridbox 2's rows on any page).
 */

namespace Merserwis\Component\MerTools\Administrator\Helper;

\defined('_JEXEC') or die;

final class SliderCarousel
{
    /** what a carousel cannot keep of a slider: language keys COM_MERTOOLS_SLIDERS_LOST_<code> */
    public const LOST_LINK = 'LINK';

    public const LOST_EFFECT = 'EFFECT';

    public const LOST_HIDDEN = 'HIDDEN';

    public const LOST_VIDEO = 'VIDEO';

    private const BREAKPOINTS = ['laptop', 'tablet', 'tablet-portrait', 'phone', 'phone-portrait'];

    /** the settings of a carousel taken as they are from the slider, at every breakpoint */
    private const SAME = ['disable', 'margin', 'padding', 'border', 'shadow', 'positioning', 'appearance', 'motions'];

    /**
     * The sliders of a page and the content of their slides.
     *
     * @return list<array{id: string, slides: list<array{title: string, background: string, image: string, link: string,
     *         blocks: list<array{type: string, text: string, images: list<string>, links: list<string>}>}>}>
     */
    public static function read(string $html, object $items): array
    {
        $out = [];
        foreach (self::sliders($html) as $slider) {
            $set    = $items->{$slider['id']} ?? null;
            $keys   = self::slideKeys($set);
            $slides = [];
            foreach ($slider['slides'] as $i => $slide) {
                $one      = isset($keys[$i]) ? $set->slides->{$keys[$i]} : null;
                $bg       = $one->desktop->background ?? null;
                $slides[] = [
                    'title'      => (string) ($one->title ?? ''),
                    'background' => (string) ($bg->type ?? ''),
                    'image'      => ($bg->type ?? '') === 'image' ? (string) ($bg->image->image ?? '') : (($bg->type ?? '') === 'video' ? (string) ($bg->video->id ?? $bg->video->source ?? '') : ''),
                    'link'       => (string) ($one->link->href ?? ''),
                    'blocks'     => self::blocks(substr($html, $slide['inner'], $slide['innerEnd'] - $slide['inner'])),
                ];
            }
            $out[] = ['id' => $slider['id'], 'slides' => $slides];
        }

        return $out;
    }

    /**
     * The page with each slider turned into a carousel.
     *
     * @param object   $carousel Gridbox 3's settings of a new carousel (content-carousel.json)
     * @param object   $section  Gridbox 3's settings of a new section (section.json)
     * @param int      $time     the first number of the new elements' ids (item-<n>), a time in ms as Gridbox's
     *
     * @return array{html: string, items: object, done: list<string>, lost: array<string, list<string>>, failed: list<string>}
     *         done: the sliders turned; lost: what each could not keep; failed: sliders left as they were (their
     *         slides do not match their settings)
     */
    public static function convert(string $html, object $items, object $carousel, object $section, int $time): array
    {
        $items = self::copy($items);
        $done  = $failed = [];
        $lost  = [];
        $next  = function () use (&$time, $html, $items): string {
            do {
                $id = 'item-' . $time++;
            } while (isset($items->$id) || str_contains($html, 'id="' . $id . '"'));

            return $id;
        };
        // from the end: the places of the sliders before the one changed stay where they are
        foreach (array_reverse(self::sliders($html)) as $slider) {
            $id   = $slider['id'];
            $set  = $items->$id ?? null;
            $keys = self::slideKeys($set);
            if (!$set || \count($keys) !== \count($slider['slides'])) {
                $failed[] = $id;
                continue;
            }
            $new    = self::copy($carousel);
            $titles = new \stdClass();
            $parts  = '';
            $why    = [];
            $n      = 0;
            foreach ($slider['slides'] as $i => $slide) {
                $one = $set->slides->{$keys[$i]};
                // a slide Gridbox 2 hides: the carousel would show it
                if (!empty($one->unpublish)) {
                    $why[self::LOST_HIDDEN] = true;
                    continue;
                }
                $n++;
                $titles->$n = (object) ['title' => (string) ($one->title ?? 'Slide ' . $n)];
                $sid        = $next();
                $items->$sid = self::section($section, $one, $set);
                if (($one->desktop->background->type ?? '') === 'video') {
                    $why[self::LOST_VIDEO] = true;
                }
                if (trim((string) ($one->link->href ?? '')) !== '') {
                    $why[self::LOST_LINK] = true;
                }
                $parts .= "\n" . '<div class="ba-carousel-item"><div class="ba-wrapper tabs-content-wrapper ba-border-reset ba-shadow-reset">'
                    . '<div class="ba-section ba-border ba-shadow" id="' . $sid . '"><div class="ba-overlay"></div><div class="ba-section-items">'
                    . self::rows($html, $slide) . '</div></div></div></div>';
            }
            // the carousel only slides sideways (Gridbox 2's Offset Horizontal)
            if (!\in_array($set->animation ?? 'ba-fade-in', ['ba-offset-horizontal', 'ba-offset-horizontal-fast'], true)) {
                $why[self::LOST_EFFECT] = true;
            }
            self::settings($new, $set, $titles);
            $items->$id = $new;
            $dots       = '';
            for ($k = 1; $k <= $n; $k++) {
                $dots .= '<button class="' . ($k === 1 ? 'active' : '') . '" data-ind="' . $k . '" aria-label="Slide ' . $k . '"></button>';
            }
            $nav = fn (string $dir, string $points) => '<button type="button" class="ba-nav-icon ba-nav-' . $dir
                . ' ba-border ba-shadow ba-border-reset ba-shadow-reset" data-direction="' . $dir . '" aria-label="' . ($dir === 'prev' ? 'Previous' : 'Next') . '">'
                . '<svg viewBox="0 0 24 24" width="24" height="24" stroke="currentColor" stroke-width="1.5" fill="none" stroke-linecap="round" stroke-linejoin="round">'
                . '<polyline points="' . $points . '"></polyline></svg></button>';
            $out = '<div class="ba-item-content-carousel ba-item ba-border ba-shadow ba-border-reset ba-shadow-reset" id="' . $id . '">'
                . '<div class="ba-carousel-wrapper"><div class="ba-carousel-track">' . $parts . "\n</div>"
                . '<div class="ba-carousel-dots">' . $dots . '</div>' . $nav('prev', '15 18 9 12 15 6') . $nav('next', '9 18 15 12 9 6') . '</div></div>';
            $html   = substr($html, 0, $slider['start']) . $out . substr($html, $slider['end']);
            $done[] = $id;
            $lost[$id] = array_keys($why);
        }

        return ['html' => $html, 'items' => $items, 'done' => array_reverse($done), 'lost' => $lost, 'failed' => array_reverse($failed)];
    }

    /** the carousel's settings from the slider's */
    private static function settings(object $new, object $set, object $titles): void
    {
        $d = $new->desktop;
        $s = $set->desktop ?? new \stdClass();
        foreach (self::SAME as $key) {
            if (isset($s->$key)) {
                $d->$key = self::copy($s->$key);
            }
        }
        foreach (['height', 'arrows', 'dots'] as $key) {
            if (isset($s->view->$key)) {
                $d->view->$key = $s->view->$key;
            }
        }
        // one slide at a time and no gap, as the slider showed them
        $d->gap      = 0;
        $show        = $set->slideshow ?? new \stdClass();
        $d->slideset = (object) ['delay' => (int) ($show->delay ?? 5000), 'mode' => 'set', 'count' => 1,
            'pause' => (bool) ($show->pause ?? false), 'autoplay' => (bool) ($show->autoplay ?? false)];
        if (isset($s->arrows)) {
            self::arrows($d->arrows, $s->arrows);
        }
        if (isset($s->dots)) {
            $d->dots = self::copy($s->dots);
        }
        $d->slides = $titles;
        foreach (self::BREAKPOINTS as $bp) {
            $from = $set->$bp ?? null;
            if (!\is_object($from)) {
                continue;
            }
            $to = \is_object($new->$bp ?? null) ? $new->$bp : new \stdClass();
            foreach (self::SAME as $key) {
                if (isset($from->$key)) {
                    $to->$key = self::copy($from->$key);
                }
            }
            if (isset($from->view)) {
                $to->view = self::copy($from->view);
                unset($to->view->fullscreen);
            }
            if (isset($from->dots)) {
                $to->dots = self::copy($from->dots);
            }
            if (isset($from->arrows->size) || isset($from->arrows->padding)) {
                $to->arrows = (object) array_intersect_key((array) $from->arrows, ['size' => 1, 'padding' => 1]);
            }
            $new->$bp = $to;
        }
        foreach (['access', 'access_view', 'suffix'] as $key) {
            if (isset($set->$key)) {
                $new->$key = $set->$key;
            }
        }
        $new->presets = '';
        $new->type    = 'content-carousel';
    }

    /** Gridbox 2's arrows (colors, or normal / hover; border and shadow with or without their states) as Gridbox 3's */
    private static function arrows(object $to, object $from): void
    {
        foreach (['size', 'padding'] as $key) {
            if (isset($from->$key)) {
                $to->$key = $from->$key;
            }
        }
        if (isset($from->colors->default)) {
            $to->colors = self::copy($from->colors);
        } elseif (isset($from->normal)) {
            $to->colors->default->color                = $from->normal->color ?? $to->colors->default->color;
            $to->colors->default->{'background-color'} = $from->normal->background ?? $to->colors->default->{'background-color'};
            $to->colors->hover->color                  = $from->hover->color ?? $to->colors->hover->color;
            $to->colors->hover->{'background-color'}   = $from->hover->background ?? $to->colors->hover->{'background-color'};
        }
        foreach (['border', 'shadow'] as $key) {
            if (isset($from->$key)) {
                $to->$key = self::copy($from->$key->default ?? $from->$key);
            }
        }
    }

    /**
     * The settings of a slide's section: the slide's background and overlay, no padding of its own, and the slider's
     * height (or its full screen) as the section's, so the background fills the slide as it did (a carousel's slide is
     * as high as its content, set in the middle of the carousel's height)
     */
    private static function section(object $defaults, object $slide, object $slider): object
    {
        $section = self::copy($defaults);
        $section->desktop->padding->default = (object) ['top' => '0', 'bottom' => '0', 'left' => '', 'right' => ''];
        $section->desktop->full = (object) ['fullscreen' => !empty($slider->desktop->view->fullscreen), 'fullwidth' => true];
        if (isset($slider->desktop->view->height)) {
            $section->desktop->view = (object) ['height' => $slider->desktop->view->height];
        }
        self::background($section->desktop, $slide->desktop ?? null);
        foreach (self::BREAKPOINTS as $bp) {
            $view = $slider->$bp->view ?? null;
            if (isset($slide->$bp->background) || isset($slide->$bp->overlay) || isset($view->height) || isset($view->fullscreen)) {
                $section->$bp = \is_object($section->$bp ?? null) ? $section->$bp : new \stdClass();
                self::background($section->$bp, $slide->$bp ?? null, false);
                if (isset($view->height)) {
                    $section->$bp->view = (object) ['height' => $view->height];
                }
                if (isset($view->fullscreen)) {
                    $section->$bp->full = (object) ['fullscreen' => (bool) $view->fullscreen];
                }
            }
        }

        return $section;
    }

    /** a slide's background and overlay into a section's settings, with the states Gridbox 3 reads them from */
    private static function background(object $to, ?object $from, bool $all = true): void
    {
        if (isset($from->background)) {
            $bg = $all ? self::merge($to->background, $from->background) : self::copy($from->background);
            $to->background = $bg;
            $to->{'background-states'} = (object) (['default' => (object) ['color' => $bg->color ?? '',
                'image' => ($bg->type ?? '') === 'image' ? (string) ($bg->image->image ?? '') : '']]
                + ($all ? (array) $to->{'background-states'} : []));
            if (isset($bg->video) && $all) {
                $to->video = self::merge($to->video, $bg->video);
            }
        }
        if (isset($from->overlay)) {
            $ov = $all ? self::merge($to->overlay, $from->overlay) : self::copy($from->overlay);
            $to->overlay = $ov;
            $to->{'overlay-states'} = (object) (['default' => (object) ['type' => $ov->type ?? 'none', 'color' => $ov->color ?? '']]
                + ($all ? (array) $to->{'overlay-states'} : []));
        }
    }

    /** the rows of a slide, as they are in the page */
    private static function rows(string $html, array $slide): string
    {
        $out = '';
        foreach (self::children(self::mask($html), $slide['inner'], $slide['innerEnd']) as [$start, $end]) {
            if (preg_match('#^<div\b[^>]*\bclass="[^"]*\bba-row-wrapper\b#', substr($html, $start, 400))) {
                $out .= substr($html, $start, $end - $start);
            }
        }

        return $out;
    }

    /**
     * The sliders: where each begins and ends, its id, and its slides (where the inside of each slide's column is).
     *
     * @return list<array{id: string, start: int, end: int, slides: list<array{inner: int, innerEnd: int}>}>
     */
    private static function sliders(string $page): array
    {
        $html = self::mask($page);
        $out  = [];
        $at  = 0;
        while (preg_match('#<div\b[^>]*\bclass="[^"]*\bba-item-content-slider\b[^"]*"[^>]*>#', $html, $m, PREG_OFFSET_CAPTURE, $at)) {
            $start = $m[0][1];
            $end   = self::close($html, $start, 'div');
            $at    = $start + 1;
            if ($end < 0 || !preg_match('#\bid="([^"]+)"#', $m[0][0], $id)) {
                continue;
            }
            $slides = [];
            $from   = $start;
            while (preg_match('#<li\b[^>]*\bclass="[^"]*\bitem\b[^"]*"[^>]*>#', $html, $li, PREG_OFFSET_CAPTURE, $from) && $li[0][1] < $end) {
                $liEnd = self::close($html, $li[0][1], 'li');
                if ($liEnd < 0 || $liEnd > $end) {
                    break;
                }
                // the slide's column: the first .ba-grid-column in it
                if (preg_match('#<div\b[^>]*\bclass="[^"]*\bba-grid-column\b[^"]*"[^>]*>#', $html, $col, PREG_OFFSET_CAPTURE, $li[0][1]) && $col[0][1] < $liEnd) {
                    $colEnd   = self::close($html, $col[0][1], 'div');
                    $slides[] = ['inner' => $col[0][1] + \strlen($col[0][0]), 'innerEnd' => $colEnd - \strlen('</div>')];
                }
                $from = $liEnd;
            }
            $out[] = ['id' => $id[1], 'start' => $start, 'end' => $end, 'slides' => $slides];
            $at    = $end;
        }

        return $out;
    }

    /**
     * The page with what is no markup blanked out, at the same length: comments, the inside of script, style and
     * textarea, and < > in quoted attribute values — so a "<div" in them is not taken for a tag.
     */
    private static function mask(string $html): string
    {
        $attrs = static fn (string $tag): string => preg_replace_callback('#"[^"]*"|\'[^\']*\'#', static fn ($q) => strtr($q[0], '<>', '  '), $tag);

        return preg_replace_callback(
            '#<!--.*?-->|(<(script|style|textarea)\b(?:"[^"]*"|\'[^\']*\'|[^\'">])*>)(.*?)(</\2\s*>)|<[a-z][a-z0-9-]*\b(?:"[^"]*"|\'[^\']*\'|[^\'">])*>#is',
            static function ($m) use ($attrs) {
                if (str_starts_with($m[0], '<!--')) {
                    return str_repeat(' ', \strlen($m[0]));
                }
                if (($m[1] ?? '') !== '') {
                    return $attrs($m[1]) . str_repeat(' ', \strlen($m[3])) . $m[4];
                }

                return $attrs($m[0]);
            },
            $html
        ) ?? $html;
    }

    /** where the element whose start tag begins at $start ends (after its end tag), or -1 */
    private static function close(string $html, int $start, string $tag): int
    {
        $depth = 0;
        $at    = $start;
        while (preg_match('#<(/?)' . $tag . '\b[^>]*>#i', $html, $m, PREG_OFFSET_CAPTURE, $at)) {
            $depth += $m[1][0] === '' ? 1 : -1;
            $at     = $m[0][1] + \strlen($m[0][0]);
            if ($depth === 0) {
                return $at;
            }
        }

        return -1;
    }

    /** the elements directly in a stretch of HTML: [start, end] of each */
    private static function children(string $html, int $from, int $to): array
    {
        $out = [];
        while (preg_match('#<([a-z][a-z0-9]*)\b#i', $html, $m, PREG_OFFSET_CAPTURE, $from) && $m[0][1] < $to) {
            $end = self::close($html, $m[0][1], $m[1][0]);
            if ($end < 0 || $end > $to) {
                break;
            }
            $out[] = [$m[0][1], $end];
            $from  = $end;
        }

        return $out;
    }

    /** the keys of a slider's slides in their order */
    private static function slideKeys(?object $set): array
    {
        $keys = array_keys((array) ($set->slides ?? []));
        sort($keys, SORT_NUMERIC);

        return $keys;
    }

    /**
     * The elements of a slide and what they show: their text, pictures and links (Gridbox's own parts of the editor
     * left out).
     */
    private static function blocks(string $html): array
    {
        $doc = new \DOMDocument();
        if (trim($html) === '' || !@$doc->loadHTML('<?xml encoding="utf-8"?><div id="mt-root">' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING)) {
            return [];
        }
        $xp   = new \DOMXPath($doc);
        $skip = './/*[contains(concat(" ", normalize-space(@class), " "), " ba-edit-item ") or contains(concat(" ", normalize-space(@class), " "), " empty-item ")'
            . ' or contains(concat(" ", normalize-space(@class), " "), " column-info ")]';
        foreach (iterator_to_array($xp->query($skip)) as $node) {
            $node->parentNode?->removeChild($node);
        }
        $out = [];
        // the outermost elements (an element of Gridbox's in another one is part of it)
        $query = '//*[contains(concat(" ", normalize-space(@class), " "), " ba-item ")][not(ancestor::*[contains(concat(" ", normalize-space(@class), " "), " ba-item ")])]';
        foreach ($xp->query($query) as $el) {
            preg_match('#\bba-item-([a-z0-9-]+)#', $el->getAttribute('class'), $type);
            $images = $links = [];
            foreach ($xp->query('.//img[@src]', $el) as $img) {
                $images[] = $img->getAttribute('src');
            }
            foreach ($xp->query('.//a[@href]', $el) as $a) {
                $href = trim($a->getAttribute('href'));
                if ($href !== '' && $href[0] !== '#' && !preg_match('#^javascript:#i', $href)) {
                    $links[] = $href;
                }
            }
            $text  = trim((string) preg_replace('/[ \t\r\n\x{a0}]+/u', ' ', $el->textContent));
            $out[] = ['type' => $type[1] ?? '', 'text' => $text, 'images' => array_values(array_unique($images)), 'links' => array_values(array_unique($links))];
        }

        return $out;
    }

    /** a deep copy of settings */
    private static function copy(mixed $value): mixed
    {
        return json_decode((string) json_encode($value));
    }

    /** defaults with the values of another object put over them, as Gridbox extends its settings */
    private static function merge(object $base, object $over): object
    {
        $out = self::copy($base);
        foreach ($over as $key => $value) {
            $out->$key = \is_object($value) && \is_object($out->$key ?? null) ? self::merge($out->$key, $value) : self::copy($value);
        }

        return $out;
    }
}
