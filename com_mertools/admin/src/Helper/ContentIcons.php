<?php

/**
 * @package     Merserwis.Component
 * @subpackage  com_mertools
 *
 * Pages using icons of Gridbox 2's fonts (Font Awesome, Flaticon, Material): Gridbox 3 shows only SVG icons, so
 * they are named on the control panel under Gridbox 3, with how many icons each has, and turned into SVG
 * (IconSvg::convert) a page at a time or all at once, each page first kept as a version of Gridbox's own
 * (ContentSliders::rewrite).
 */

namespace Merserwis\Component\MerTools\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Tool\IconFont;

final class ContentIcons
{
    /** the most pages listed */
    private const LIMIT = 50;

    /**
     * The pages to look at: an icon class of Font Awesome or Flaticon in their HTML, or of any of the packs in their
     * elements' settings (not the name of a turned icon's SVG, "flaticon-add.svg"). Material's class in the HTML only
     * in data-icon of Gridbox 2's Icon element (which has it nowhere else): Gridbox 2's editor saves its own toolbars
     * with Material's classes in every page.
     */
    private static function where(DatabaseInterface $db): string
    {
        return '(' . $db->quoteName('params') . ' REGEXP ' . $db->quote('(fa[srlb]? fa-|flaticon-)[a-z0-9]|data-icon="zmdi zmdi-[a-z0-9]')
            . ' OR ' . $db->quoteName('style') . ' REGEXP ' . $db->quote('"(fa[srlb]? fa-|zmdi zmdi-)[a-z0-9]|"flaticon-[a-z0-9-]+[ "]') . ')'
            . ' AND ' . $db->quoteName('page_category') . ' <> ' . $db->quote('trashed');
    }

    /**
     * @return list<array{id: int, title: string, icons: int, missing: list<string>}|array{more: int}> icons: how many
     *         would be turned into SVG; missing: classes the fonts do not have; more (after the last listed): pages past the limit
     */
    public static function find(): array
    {
        // the plugin's fonts and their reader: not there while the plugin is off
        if (!class_exists(IconFont::class)) {
            return [];
        }
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $fonts = new IconFont();
        $find  = [$fonts, 'find'];
        $out   = [];
        try {
            $query = $db->createQuery()->select(array_map([$db, 'quoteName'], ['id', 'title', 'params', 'style']))->from($db->quoteName('#__gridbox_pages'))
                ->where(self::where($db))->order($db->quoteName('title'));
            $rows = $db->setQuery($query, 0, self::LIMIT)->loadAssocList();
        } catch (\Throwable $e) {
            return [];
        }
        foreach ($rows as $row) {
            $items = json_decode((string) $row['style']);
            $done  = IconSvg::convert((string) $row['params'], \is_object($items) ? $items : new \stdClass(), $find);
            if ($done['icons'] + $done['settings'] + \count($done['missing']) > 0) {
                $out[] = ['id' => (int) $row['id'], 'title' => (string) $row['title'], 'icons' => $done['icons'] + $done['settings'], 'missing' => $done['missing']];
            }
        }
        if (\count($rows) === self::LIMIT) {
            $more = (int) $db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__gridbox_pages'))->where(self::where($db)))->loadResult() - self::LIMIT;
            if ($more > 0) {
                $out[] = ['more' => $more];
            }
        }

        return $out;
    }

    /** every page to look at, past the list's 50 too */
    public static function pageIds(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        return array_map('intval', $db->setQuery($db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__gridbox_pages'))
            ->where(self::where($db))->order($db->quoteName('id')))->loadColumn());
    }

    /**
     * A page's icons turned into SVG.
     *
     * @return array{icons: int, settings: int, missing: list<string>, version: string}|string the result, or the
     *         language key of why nothing was done
     */
    public static function convertPage(int $id, int $lockIdle): array|string
    {
        $fonts = class_exists(IconFont::class) ? new IconFont() : null;
        if ($fonts?->svg('fas', 'check') === null) {
            return 'COM_MERTOOLS_ICONS_NO_FONTS';
        }

        return ContentSliders::rewrite($id, $lockIdle, 'COM_MERTOOLS_ICONS_', 'MerTools: SVG icons ' . date('Y-m-d H:i:s'), function (string $html, object $items) use ($fonts): ?array {
            $out = IconSvg::convert($html, $items, [$fonts, 'find']);

            return $out['icons'] + $out['settings'] > 0 ? $out : null;
        });
    }
}
