<?php

/**
 * @package     Merserwis.Component
 * @subpackage  com_mertools
 *
 * The icons of Gridbox 2's fonts in a page's HTML and settings ("items") turned into SVG, as Gridbox 3's editor
 * keeps an icon (the SVG from MerTools' copy of the fonts, Tool/IconFont).
 *
 * HTML: each <i class="fas fa-phone"></i> becomes the icon's <svg> in its place (the other classes of the <i>,
 * as Gridbox's ba-btn-transition, kept on it); Gridbox 3 finds an element's icon as "i, svg". Gridbox 2's editor
 * parts saved with a page (Add New Plugin, the column resizer, the toolbars) keep theirs. The HTML is changed only
 * where the icons are, so the rest of the page stays as it was, byte for byte.
 *
 * Settings, where Gridbox 3 reads an icon from: an icon class at "icon" (an item of an icon list, a social icon,
 * a feature box's item, a menu item, a hotspot, the scroll-to button) or at "icon.icon" (a button, the cart, the
 * search, the wishlist) gets "svg": {name, path} next to it and is emptied (Gridbox 3 shows the class as well,
 * else, as an <i>); the breadcrumbs' "home-icon" and "separator-icon" go to svg.home and svg.separator; the Icon
 * element, whose class Gridbox 2 kept in the HTML only, gets its "svg".
 */

namespace Merserwis\Component\MerTools\Administrator\Helper;

\defined('_JEXEC') or die;

final class IconSvg
{
    /** Gridbox 2's editor parts in a page's HTML: their icons are the editor's */
    private const CHROME = ['ba-edit-item', 'empty-item', 'ba-column-resizer', 'ba-box-model'];

    /** the breadcrumbs' icons: their key in svg => the key of their class */
    private const CRUMBS = ['home' => 'home-icon', 'separator' => 'separator-icon'];

    /** Does a class attribute name an icon of Gridbox 2's packs (whether or not its font has it)? */
    public static function looks(string $class): bool
    {
        $set = array_flip(preg_split('/\s+/', trim($class), -1, PREG_SPLIT_NO_EMPTY) ?: []);
        foreach (array_keys($set) as $token) {
            if (str_starts_with($token, 'flaticon-') || str_starts_with($token, 'zmdi-') && isset($set['zmdi'])
                || str_starts_with($token, 'fa-') && (isset($set['fa']) || isset($set['fas']) || isset($set['far']) || isset($set['fab']) || isset($set['fal']))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param callable(string): ?array $find an icon by its class attribute (IconFont::find)
     *
     * @return array{html: string, items: object, icons: int, settings: int, missing: list<string>} icons: in the
     *         HTML, settings: in the settings, missing: classes of the packs their fonts do not have (left as they are)
     */
    public static function convert(string $html, object $items, callable $find): array
    {
        $items   = json_decode((string) json_encode($items));
        $missing = [];
        $mask    = SliderCarousel::mask($html);
        $skip    = [];
        foreach (self::CHROME as $name) {
            foreach (self::elements($mask, $name) as [$start, $end]) {
                $skip[] = [$start, $end];
            }
        }
        $done = [];
        preg_match_all('#<i\b[^>]*>\s*</i\s*>#i', $mask, $tags, PREG_OFFSET_CAPTURE);
        foreach ($tags[0] as [$tag, $at]) {
            $len = \strlen($tag);
            // the start tag's attributes, read from the page (the mask's tag ends at the same '>')
            preg_match_all('#\s([^\s=/>"\']+)(?:\s*=\s*("[^"]*"|\'[^\']*\'|[^\s"\'>]+))?#', substr($html, $at + 2, strpos($tag, '>') - 2), $attrs, PREG_SET_ORDER);
            $class = null;
            $keep  = [];
            foreach ($attrs as $a) {
                $name = strtolower($a[1]);
                if ($name === 'class') {
                    $value = $a[2] ?? '';
                    $class ??= $value !== '' && ($value[0] === '"' || $value[0] === "'") ? substr($value, 1, -1) : $value;
                } elseif ($name !== 'data-icon') {
                    // data-icon: Gridbox 2's Icon element names its class there, Gridbox 3 does not use it
                    $keep[$name] = ' ' . ltrim($a[0]);
                }
            }
            if ($class === null || !self::looks($class)) {
                continue;
            }
            foreach ($skip as [$from, $to]) {
                if ($at >= $from && $at < $to) {
                    continue 2;
                }
            }
            $icon = $find(html_entity_decode($class, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($icon === null) {
                $missing[] = trim($class);
                continue;
            }
            $svg = $icon['svg'];
            if (array_intersect_key($keep, ['aria-hidden' => 1, 'aria-label' => 1, 'aria-labelledby' => 1, 'role' => 1])) {
                // an icon the page describes (or hides itself) keeps its own meaning
                $svg = str_replace(' aria-hidden="true"', '', $svg);
            }
            $svg    = '<svg' . ($icon['rest'] === '' ? '' : ' class="' . htmlspecialchars($icon['rest'], ENT_QUOTES, 'UTF-8') . '"') . implode('', $keep) . substr($svg, 4);
            $done[] = ['at' => $at, 'len' => $len, 'svg' => $svg, 'icon' => $icon];
        }
        // the Icon element: its icon only in the HTML
        foreach (self::elements($mask, 'ba-item-icon', true) as [$start, $end, $id]) {
            foreach ($done as $one) {
                if ($one['at'] > $start && $one['at'] < $end && isset($items->$id) && \is_object($items->$id)) {
                    $items->$id->svg = self::svg($one['icon']);
                    break;
                }
            }
        }
        foreach (array_reverse($done) as $one) {
            $html = substr($html, 0, $one['at']) . $one['svg'] . substr($html, $one['at'] + $one['len']);
        }
        $settings = 0;
        foreach ($items as $item) {
            if (\is_object($item)) {
                self::settings($item, $find, $settings, $missing);
            }
        }

        return ['html' => $html, 'items' => $items, 'icons' => \count($done), 'settings' => $settings, 'missing' => array_values(array_unique($missing))];
    }

    /** an element's settings and those in it: their icon classes turned into svg */
    private static function settings(object $o, callable $find, int &$count, array &$missing): void
    {
        $one = function (string $class) use ($find, &$count, &$missing): ?object {
            $icon = $find($class);
            if ($icon === null) {
                $missing[] = trim($class);

                return null;
            }
            $count++;

            return self::svg($icon);
        };
        // first the icon at this level: its class in an object "icon" is not an icon of that object
        if (\is_string($o->icon ?? null) && self::looks($o->icon) && ($svg = $one($o->icon))) {
            $o->svg  = $svg;
            $o->icon = '';
        } elseif (\is_object($o->icon ?? null) && \is_string($o->icon->icon ?? null) && self::looks($o->icon->icon) && ($svg = $one($o->icon->icon))) {
            $o->svg       = $svg;
            $o->icon->icon = '';
        }
        foreach (self::CRUMBS as $part => $key) {
            if (\is_string($o->$key ?? null) && self::looks($o->$key) && ($svg = $one($o->$key))) {
                $o->svg        = \is_object($o->svg ?? null) && !isset($o->svg->path) ? $o->svg : new \stdClass();
                $o->svg->$part = $svg;
                $o->$key       = '';
            }
        }
        foreach ($o as $key => $value) {
            if ($key === 'svg') {
                continue;
            }
            foreach (\is_array($value) ? $value : [$value] as $child) {
                if (\is_object($child)) {
                    self::settings($child, $find, $count, $missing);
                }
            }
        }
    }

    /** an icon as Gridbox 3 keeps it in an element's settings */
    private static function svg(array $icon): object
    {
        return (object) ['name' => $icon['name'], 'path' => $icon['svg']];
    }

    /**
     * The elements with a class: where each begins and ends (and its id).
     *
     * @return list<array{0: int, 1: int, 2: string}>
     */
    private static function elements(string $mask, string $class, bool $id = false): array
    {
        $out = [];
        $at  = 0;
        while (preg_match('#<([a-z][a-z0-9]*)\b[^>]*\sclass\s*=\s*"(?:[^"]*\s)?' . preg_quote($class, '#') . '(?:\s[^"]*)?"[^>]*>#i', $mask, $m, PREG_OFFSET_CAPTURE, $at)) {
            $start = $m[0][1];
            $end   = SliderCarousel::close($mask, $start, $m[1][0]);
            $at    = $start + 1;
            if ($end < 0) {
                continue;
            }
            $out[] = [$start, $end, $id && preg_match('#\sid\s*=\s*"([^"]+)"#', $m[0][0], $i) ? $i[1] : ''];
        }

        return $out;
    }
}
