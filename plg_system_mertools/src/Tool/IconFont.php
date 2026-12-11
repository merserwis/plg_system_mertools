<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Gridbox 2's icon fonts as SVG: Font Awesome 5 Free (fa / fas, far, fab), Flaticon (flaticon-) and Material
 * Design Iconic Font (zmdi zmdi-). Gridbox 3 shows only SVG icons and no longer ships the first two, so an icon
 * class of Gridbox 2 shows nothing. The fonts and their stylesheets come with MerTools (media/icons, as Gridbox
 * 2.20.5 shipped them): a class is found in the stylesheet (".fa-heart:before{content:"\f004"}"), its character in
 * the font's cmap, its glyph's outline in glyf, and the outline written as an SVG path.
 *
 * The SVG is drawn as the font drew the glyph: the whole em high (viewBox 0 0 advance 512, the baseline at the
 * font's typographic ascender), 1em high and as wide as the glyph's advance, in currentColor, so it stands where the font's
 * glyph stood and Gridbox 3's sizes of SVG icons (width and height) apply.
 */

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

final class IconFont
{
    /** the packs: font, stylesheet, the prefix of their classes, how a class is written */
    public const PACKS = [
        'fas'      => ['font' => 'fontawesome/fa-solid-900.woff', 'css' => 'fontawesome/fontawesome.css', 'prefix' => 'fa-', 'class' => 'fas fa-%s'],
        'far'      => ['font' => 'fontawesome/fa-regular-400.woff', 'css' => 'fontawesome/fontawesome.css', 'prefix' => 'fa-', 'class' => 'far fa-%s'],
        'fab'      => ['font' => 'fontawesome/fa-brands-400.woff', 'css' => 'fontawesome/fontawesome.css', 'prefix' => 'fa-', 'class' => 'fab fa-%s'],
        'flaticon' => ['font' => 'outline/flaticon.woff', 'css' => 'outline/flaticon.css', 'prefix' => 'flaticon-', 'class' => 'flaticon-%s'],
        'zmdi'     => ['font' => 'material/material.woff', 'css' => 'material/material.css', 'prefix' => 'zmdi-', 'class' => 'zmdi zmdi-%s'],
    ];

    /** Font Awesome's style classes and their font; fa is the solid one, fal (Pro's light) is not in Free: regular */
    private const FA_STYLES = ['fa' => 'fas', 'fas' => 'fas', 'far' => 'far', 'fal' => 'far', 'fab' => 'fab'];

    /** where the fonts are */
    private string $dir;

    /** @var array<string, array<string, int>> by stylesheet: class name (without its dot) => character */
    private array $codes = [];

    /** @var array<string, array|null> by font: its tables, null when it cannot be read */
    private array $fonts = [];

    public function __construct(?string $dir = null)
    {
        $this->dir = rtrim($dir ?? JPATH_ROOT . '/media/plg_system_mertools/icons', '/');
    }

    /**
     * An icon of Gridbox 2 named by the class attribute of its <i>.
     *
     * @return array{pack: string, name: string, class: string, rest: string, svg: string}|null name: as a file of
     *         Gridbox 3's library ("fas-fa-heart.svg"), class: the icon's own classes, rest: the attribute's other
     *         classes (Gridbox's ba-btn-transition); null: no icon of these packs, or one their fonts do not have
     */
    public function find(string $classAttr): ?array
    {
        $tokens = preg_split('/\s+/', trim($classAttr), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $set    = array_flip($tokens);
        $packs  = [];
        if (isset($set['zmdi'])) {
            $packs[] = 'zmdi';
        }
        foreach (self::FA_STYLES as $style => $pack) {
            if (isset($set[$style])) {
                $packs[] = $pack;
            }
        }
        $packs[] = 'flaticon';
        foreach ($tokens as $token) {
            foreach (array_unique($packs) as $pack) {
                $prefix = self::PACKS[$pack]['prefix'];
                if (!str_starts_with($token, $prefix) || $prefix === 'zmdi-' && !isset($set['zmdi'])) {
                    continue;
                }
                $key = substr($token, \strlen($prefix));
                // a glyph Free's regular style does not have: the solid one rather than nothing
                foreach ($pack === 'far' ? ['far', 'fas'] : [$pack] as $one) {
                    $svg = $this->svg($one, $key);
                    if ($svg !== null) {
                        $rest = array_diff($tokens, [$token, 'zmdi'], array_keys(self::FA_STYLES));

                        return ['pack' => $one, 'name' => self::fileName($one, $key), 'class' => sprintf(self::PACKS[$one]['class'], $key),
                            'rest' => implode(' ', $rest), 'svg' => $svg];
                    }
                }
            }
        }

        return null;
    }

    /** "fas-fa-heart.svg": the icon's file name in Gridbox 3's library */
    public static function fileName(string $pack, string $key): string
    {
        return str_replace(['zmdi zmdi-', ' '], ['zmdi-', '-'], sprintf(self::PACKS[$pack]['class'], $key)) . '.svg';
    }

    /**
     * Every icon of a pack that its font draws, in the order of its stylesheet.
     *
     * @return list<array{name: string, class: string, svg: string}>
     */
    public function pack(string $pack): array
    {
        if (!isset(self::PACKS[$pack])) {
            return [];
        }
        $out = [];
        foreach ($this->codes(self::PACKS[$pack]['css'], self::PACKS[$pack]['prefix']) as $key => $code) {
            $svg = $this->draw(self::PACKS[$pack]['font'], $code);
            if ($svg !== null) {
                $out[] = ['name' => self::fileName($pack, $key), 'class' => sprintf(self::PACKS[$pack]['class'], $key), 'svg' => $svg];
            }
        }

        return $out;
    }

    /** the SVG of an icon by its name in the pack ("heart"), null when the pack or its font does not have it */
    public function svg(string $pack, string $key): ?string
    {
        if (!isset(self::PACKS[$pack])) {
            return null;
        }
        $code = $this->codes(self::PACKS[$pack]['css'], self::PACKS[$pack]['prefix'])[$key] ?? null;

        return $code === null ? null : $this->draw(self::PACKS[$pack]['font'], $code);
    }

    /** @return array<string, int> the names after the prefix => the character, from the stylesheet's :before rules */
    private function codes(string $css, string $prefix): array
    {
        $id = $css . '|' . $prefix;
        if (isset($this->codes[$id])) {
            return $this->codes[$id];
        }
        $out  = [];
        $text = (string) @file_get_contents($this->dir . '/' . $css);
        preg_match_all('/([^{}]+)\{\s*content\s*:\s*["\']\\\\([0-9a-f]{2,6})["\']/i', $text, $rules, PREG_SET_ORDER);
        foreach ($rules as $rule) {
            preg_match_all('/\.' . preg_quote($prefix, '/') . '([a-z0-9-]+)::?before\b/i', $rule[1], $names);
            foreach ($names[1] as $name) {
                $out[$name] ??= hexdec($rule[2]);
            }
        }

        return $this->codes[$id] = $out;
    }

    /** the SVG of a character of a font, null when the font has no glyph (or no outline) for it */
    private function draw(string $file, int $code): ?string
    {
        $font = $this->fonts[$file] ??= self::read($this->dir . '/' . $file);
        $gid  = $font === null ? 0 : self::glyphId($font['cmap'], $code);
        if ($gid <= 0 || $gid >= $font['count']) {
            return null;
        }
        $d = self::path($font, $gid);
        if ($d === '') {
            return null;
        }
        $adv = $font['advance'][min($gid, \count($font['advance']) - 1)];
        $em  = $font['em'];
        $w   = rtrim(rtrim(number_format($adv / $em, 4, '.', ''), '0'), '.');

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $adv . ' ' . $em . '" width="' . $w . 'em" height="1em" fill="currentColor" aria-hidden="true"><path d="' . $d . '"/></svg>';
    }

    /**
     * A font's tables needed for its outlines: a WOFF 1.0 (zlib-compressed tables) or a TrueType file.
     *
     * @return array{cmap: string, em: int, ascent: int, count: int, advance: list<int>, loca: list<int>, glyf: string}|null
     */
    public static function read(string $path): ?array
    {
        $data = (string) @file_get_contents($path);
        if (\strlen($data) < 12) {
            return null;
        }
        $tables = [];
        if (substr($data, 0, 4) === 'wOFF') {
            $n = unpack('n', $data, 12)[1];
            for ($i = 0; $i < $n; $i++) {
                $e = unpack('a4tag/Noffset/Ncomp/Norig', $data, 44 + $i * 20);
                $raw = substr($data, $e['offset'], $e['comp']);
                $tables[$e['tag']] = $e['comp'] < $e['orig'] ? (string) @gzuncompress($raw) : $raw;
            }
        } elseif (\in_array(substr($data, 0, 4), ["\x00\x01\x00\x00", 'true'], true)) {
            $n = unpack('n', $data, 4)[1];
            for ($i = 0; $i < $n; $i++) {
                $e = unpack('a4tag/Nsum/Noffset/Nlength', $data, 12 + $i * 16);
                $tables[$e['tag']] = substr($data, $e['offset'], $e['length']);
            }
        } else {
            return null;
        }
        foreach (['cmap', 'head', 'hhea', 'hmtx', 'maxp', 'loca', 'glyf'] as $tag) {
            if (empty($tables[$tag])) {
                return null;
            }
        }
        $em      = unpack('n', $tables['head'], 18)[1];
        $long    = unpack('n', $tables['head'], 50)[1] === 1;
        // the top of the em square: OS/2's typographic ascender (448 of 512 in all of the packs; hhea's is 449 in two)
        $ascent  = self::s16(unpack('n', \strlen($tables['OS/2'] ?? '') >= 70 ? $tables['OS/2'] : $tables['hhea'], \strlen($tables['OS/2'] ?? '') >= 70 ? 68 : 4)[1]);
        $metrics = unpack('n', $tables['hhea'], 34)[1];
        $count   = unpack('n', $tables['maxp'], 4)[1];
        $advance = [];
        for ($i = 0; $i < $metrics; $i++) {
            $advance[] = unpack('n', $tables['hmtx'], $i * 4)[1];
        }
        $loca = array_values(unpack(($long ? 'N' : 'n') . ($count + 1), $tables['loca']));
        if (!$long) {
            $loca = array_map(fn ($v) => $v * 2, $loca);
        }

        return ['cmap' => $tables['cmap'], 'em' => $em ?: 1000, 'ascent' => $ascent, 'count' => $count, 'advance' => $advance ?: [$em], 'loca' => $loca, 'glyf' => $tables['glyf']];
    }

    /** the glyph of a character: the cmap's Windows Unicode subtable, format 4 (BMP) or 12 */
    private static function glyphId(string $cmap, int $code): int
    {
        $n = unpack('n', $cmap, 2)[1];
        $best = null;
        for ($i = 0; $i < $n; $i++) {
            $e = unpack('nplatform/nencoding/Noffset', $cmap, 4 + $i * 8);
            $format = unpack('n', $cmap, $e['offset'])[1];
            if (($e['platform'] === 3 && \in_array($e['encoding'], [1, 10], true) || $e['platform'] === 0) && \in_array($format, [4, 12], true)) {
                // format 12 (every plane) over format 4
                if ($best === null || $format === 12) {
                    $best = [$e['offset'], $format];
                }
            }
        }
        if ($best === null) {
            return 0;
        }
        [$at, $format] = $best;
        if ($format === 12) {
            $groups = unpack('N', $cmap, $at + 12)[1];
            for ($g = 0; $g < $groups; $g++) {
                [, $start, $end, $first] = unpack('N3', $cmap, $at + 16 + $g * 12);
                if ($code >= $start && $code <= $end) {
                    return $first + $code - $start;
                }
            }

            return 0;
        }
        if ($code > 0xFFFF) {
            return 0;
        }
        $segs   = unpack('n', $cmap, $at + 6)[1] / 2;
        $ends   = $at + 14;
        $starts = $ends + $segs * 2 + 2;
        $deltas = $starts + $segs * 2;
        $ranges = $deltas + $segs * 2;
        for ($s = 0; $s < $segs; $s++) {
            $end = unpack('n', $cmap, $ends + $s * 2)[1];
            if ($code > $end) {
                continue;
            }
            $start = unpack('n', $cmap, $starts + $s * 2)[1];
            if ($code < $start) {
                return 0;
            }
            $delta = unpack('n', $cmap, $deltas + $s * 2)[1];
            $range = unpack('n', $cmap, $ranges + $s * 2)[1];
            if ($range === 0) {
                return ($code + $delta) & 0xFFFF;
            }
            $gid = unpack('n', $cmap, $ranges + $s * 2 + $range + ($code - $start) * 2)[1];

            return $gid === 0 ? 0 : ($gid + $delta) & 0xFFFF;
        }

        return 0;
    }

    /**
     * The outline of a simple glyph as an SVG path, y turned down from the ascent. TrueType's quadratic contours:
     * two off-curve points in a row have an on-curve point halfway between them.
     */
    private static function path(array $font, int $gid): string
    {
        $from = $font['loca'][$gid];
        $to   = $font['loca'][$gid + 1];
        if ($to <= $from) {
            return '';
        }
        $g        = $font['glyf'];
        $contours = self::s16(unpack('n', $g, $from)[1]);
        // shortcut: a composite glyph (contours < 0) is drawn as nothing; none in the fonts of the packs, add one if a font has them
        if ($contours <= 0) {
            return '';
        }
        $ends  = array_values(unpack('n' . $contours, $g, $from + 10));
        $total = end($ends) + 1;
        $at    = $from + 10 + $contours * 2;
        $at   += 2 + unpack('n', $g, $at)[1];
        $flags = [];
        while (\count($flags) < $total) {
            $f       = \ord($g[$at++]);
            $flags[] = $f;
            if ($f & 8) {
                $repeat = \ord($g[$at++]);
                for ($r = 0; $r < $repeat; $r++) {
                    $flags[] = $f;
                }
            }
        }
        $coords = function (int $short, int $same) use ($flags, $g, &$at, $total): array {
            $out = [];
            $v   = 0;
            for ($i = 0; $i < $total; $i++) {
                $f = $flags[$i];
                if ($f & $short) {
                    $d  = \ord($g[$at++]);
                    $v += $f & $same ? $d : -$d;
                } elseif (!($f & $same)) {
                    $v += self::s16(unpack('n', $g, $at)[1]);
                    $at += 2;
                }
                $out[] = $v;
            }

            return $out;
        };
        $xs = $coords(2, 16);
        $ys = $coords(4, 32);
        $asc = $font['ascent'];
        $num = static fn (float $v): string => rtrim(rtrim(number_format($v, 1, '.', ''), '0'), '.');
        $pt  = static fn (array $p): string => $num($p[0]) . ' ' . $num($asc - $p[1]);
        $d     = '';
        $first = 0;
        foreach ($ends as $end) {
            $pts = [];
            for ($i = $first; $i <= $end; $i++) {
                $pts[] = [$xs[$i], $ys[$i], (bool) ($flags[$i] & 1)];
            }
            $first = $end + 1;
            $n     = \count($pts);
            if ($n === 0) {
                continue;
            }
            // start on an on-curve point; with none (a circle of off-curve points only), halfway between the last and the first
            $start = null;
            foreach ($pts as $k => $p) {
                if ($p[2]) {
                    $start = $k;
                    break;
                }
            }
            if ($start === null) {
                $begin = [($pts[$n - 1][0] + $pts[0][0]) / 2, ($pts[$n - 1][1] + $pts[0][1]) / 2, true];
                $pts   = array_merge([$begin], $pts);
                $n++;
                $start = 0;
            }
            $pts   = array_merge(\array_slice($pts, $start), \array_slice($pts, 0, $start));
            $d    .= 'M' . $pt($pts[0]);
            $ctrl  = null;
            for ($k = 1; $k <= $n; $k++) {
                $p = $pts[$k % $n];
                if ($p[2]) {
                    $d   .= $ctrl === null ? 'L' . $pt($p) : 'Q' . $pt($ctrl) . ' ' . $pt($p);
                    $ctrl = null;
                } elseif ($ctrl === null) {
                    $ctrl = $p;
                } else {
                    $mid  = [($ctrl[0] + $p[0]) / 2, ($ctrl[1] + $p[1]) / 2];
                    $d   .= 'Q' . $pt($ctrl) . ' ' . $pt($mid);
                    $ctrl = $p;
                }
            }
            $d .= 'Z';
        }

        return $d;
    }

    private static function s16(int $v): int
    {
        return $v >= 0x8000 ? $v - 0x10000 : $v;
    }
}
