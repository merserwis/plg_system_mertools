<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Google's fonts a site uses that Gridbox's library of fonts (#__gridbox_fonts) lacks. Gridbox keeps the
 * fonts of a page, the theme and an app as a list ({"Noto+Serif+Display":["400","700i"]}, Google's fonts only)
 * and builds the page's link to Google from it, library or not; Gridbox 2's editor showed a typography's
 * font by its name, Gridbox 3's is a list of the library's fonts only, so a font of Gridbox 2 outside the
 * library is an empty "Family" there (the page still shows it).
 */

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

final class FontList
{
    /** Gridbox's styles of Google's variants: "regular" 400, "italic" 400i, "300italic" 300i */
    public static function styles(array $variants): array
    {
        $out = [];
        foreach ($variants as $variant) {
            $variant = (string) $variant;
            $style   = match (true) {
                $variant === 'regular' => '400',
                $variant === 'italic' => '400i',
                (bool) preg_match('/^(\d{3})italic$/', $variant, $m) => $m[1] . 'i',
                (bool) preg_match('/^\d{3}$/', $variant) => $variant,
                default => null,
            };
            if ($style !== null) {
                $out[$style] = true;
            }
        }

        return $out;
    }

    /**
     * The [font, style] the library lacks, in the order found.
     *
     * @param iterable<string>                    $lists   the fonts' lists as Gridbox keeps them (JSON)
     * @param array<string, array<string, true>>  $library the library: font ("Open+Sans") => its styles
     * @param callable(): array<string, array<string, true>> $google Gridbox's list of Google's fonts, read only
     *                                                               when something is missing: font => styles
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function missing(iterable $lists, array $library, callable $google): array
    {
        $want = [];
        foreach ($lists as $json) {
            $fonts = json_decode((string) $json, true);
            if (!\is_array($fonts) || array_is_list($fonts)) {
                continue;
            }
            foreach ($fonts as $font => $styles) {
                $font = (string) $font;
                if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9+]{0,99}$/', $font) || !\is_array($styles)) {
                    continue;
                }
                foreach ($styles as $style) {
                    if (\is_string($style) && preg_match('/^\d{3}i?$/', $style) && !isset($library[$font][$style])) {
                        $want[$font . '|' . $style] = [$font, $style];
                    }
                }
            }
        }
        if (!$want) {
            return [];
        }
        $known = $google();

        return array_values(array_filter($want, fn (array $one) => isset($known[$one[0]][$one[1]])));
    }

    /** Gridbox's list of Google's fonts (libraries/google-fonts/font.json): font with "+" => styles */
    public static function google(string $file): array
    {
        $list = json_decode((string) @file_get_contents($file), true);
        $out  = [];
        foreach (\is_array($list) ? $list : [] as $font) {
            if (\is_array($font) && \is_string($font['family'] ?? null) && \is_array($font['variants'] ?? null)) {
                $out[str_replace(' ', '+', $font['family'])] = self::styles($font['variants']);
            }
        }

        return $out;
    }
}
