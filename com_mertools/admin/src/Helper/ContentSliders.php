<?php

/**
 * @package     Merserwis.Component
 * @subpackage  com_mertools
 *
 * Where the site uses Gridbox 2's Content Slider: Gridbox 3 does not take it over (Balbooa: "discontinued and not
 * migrated automatically"), its page and its editor show nothing in its place (GridboxHelper removes
 * .ba-item-content-slider) and the first save of the page in Gridbox 3 removes it for good. So the places are named
 * before the update and after it, with what their slides hold (SliderCarousel::read), and under Gridbox 3 a page's
 * sliders can be turned into Content Carousels (SliderCarousel::convert). Both Gridbox versions keep a page's
 * elements in the same columns: HTML and settings ("items") of pages (params, style), of apps' layouts
 * (page_layout / page_items, app_layout / app_items), of system pages (html, items), and {html, items} in the
 * library, the blocks and the theme's header and footer.
 */

namespace Merserwis\Component\MerTools\Administrator\Helper;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Tool\EditLock;

final class ContentSliders
{
    /** the element's type as its settings name it (in a library item, in a string of JSON) */
    private const NEEDLE = 'content-slider';

    /** Gridbox 3's settings of a new element, by type */
    private const DEFAULTS = '/media/com_gridbox/site/libraries/json/';

    /** the most places of one kind listed */
    private const LIMIT = 50;

    /** the stylesheet Gridbox 3 makes of a page's settings when it is missing */
    private const PAGE_CSS = '/components/com_gridbox/assets/css/storage/style-';

    /**
     * @return list<array{kind: string, title: string, id: int, sliders: list<array>}> kind: page, posts (an app's
     *         layout of its posts), list (the layout of an app's list), system, theme, library, block; id: the
     *         page's (to open and to convert), else 0; sliders: SliderCarousel::read(); more (after the last of a kind
     *         listed): how many places of that kind are not
     */
    public static function find(): array
    {
        $db   = Factory::getContainer()->get(DatabaseInterface::class);
        $like = $db->quote('%' . self::NEEDLE . '%');
        $out  = [];
        // $parts: the columns holding [html, items] (a JSON of {html, items} when one), by row
        $read = function (string $kind, array $columns, string $table, string $where, callable $parts) use ($db, &$out): void {
            try {
                $query = $db->createQuery()->select(array_merge([$db->quoteName('id'), $db->quoteName('title')], array_map([$db, 'quoteName'], $columns)))
                    ->from($db->quoteName($table))->where($where)->order($db->quoteName('title'));
                $rows = $db->setQuery($query, 0, self::LIMIT)->loadAssocList();
                foreach ($rows as $row) {
                    $sliders = [];
                    foreach ($parts($row) as [$html, $items]) {
                        $items   = json_decode((string) $items);
                        $sliders = array_merge($sliders, SliderCarousel::read((string) $html, \is_object($items) ? $items : new \stdClass()));
                    }
                    $out[] = ['kind' => $kind, 'title' => (string) $row['title'], 'id' => $kind === 'page' ? (int) $row['id'] : 0, 'sliders' => $sliders];
                }
                // past the limit: how many more, so the list does not look whole
                if (\count($rows) === self::LIMIT) {
                    $more = (int) $db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName($table))->where($where))->loadResult() - self::LIMIT;
                    if ($more > 0) {
                        $out[] = ['kind' => $kind, 'title' => '', 'id' => 0, 'sliders' => [], 'more' => $more];
                    }
                }
            } catch (\Throwable $e) {
                // a table of another Gridbox version: nothing there
            }
        };
        $q    = fn (string $column) => $db->quoteName($column) . ' LIKE ' . $like;
        $json = fn (string $column) => function (array $row) use ($column): array {
            $data = json_decode((string) $row[$column]);

            return [[$data->html ?? '', isset($data->items) ? json_encode($data->items) : '{}']];
        };
        $read('page', ['params', 'style'], '#__gridbox_pages', $q('style') . ' AND ' . $db->quoteName('page_category') . ' <> ' . $db->quote('trashed'),
            fn (array $r) => [[$r['params'], $r['style']]]);
        $read('posts', ['page_layout', 'page_items'], '#__gridbox_app', $q('page_items'), fn (array $r) => [[$r['page_layout'], $r['page_items']]]);
        $read('list', ['app_layout', 'app_items'], '#__gridbox_app', $q('app_items'), fn (array $r) => [[$r['app_layout'], $r['app_items']]]);
        $read('system', ['html', 'items'], '#__gridbox_system_pages', $q('items'), fn (array $r) => [[$r['html'], $r['items']]]);
        // the theme's presets may hold the element's name as a key: its type only
        $read('theme', ['params'], '#__template_styles', $db->quoteName('template') . ' = ' . $db->quote('gridbox') . ' AND ' . $db->quoteName('params')
            . ' LIKE ' . $db->quote('%"type":"' . self::NEEDLE . '"%'), function (array $r): array {
                $data = json_decode((string) $r['params']);
                $out  = [];
                foreach (['header', 'footer'] as $part) {
                    $out[] = [$data->$part->html ?? '', isset($data->$part->items) ? json_encode($data->$part->items) : '{}'];
                }

                return $out;
            });
        $read('library', ['item'], '#__gridbox_library', $q('item'), $json('item'));
        $read('block', ['item'], '#__gridbox_page_blocks', $q('item'), $json('item'));

        return $out;
    }

    /** every page (not in the trash) with a slider, past the list's 50 too */
    public static function pageIds(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);

        return array_map('intval', $db->setQuery($db->createQuery()->select($db->quoteName('id'))->from($db->quoteName('#__gridbox_pages'))
            ->where($db->quoteName('style') . ' LIKE ' . $db->quote('%' . self::NEEDLE . '%'))
            ->where($db->quoteName('page_category') . ' <> ' . $db->quote('trashed'))->order($db->quoteName('id')))->loadColumn());
    }

    /**
     * A page's sliders turned into carousels (Gridbox 3 only): the page as it was first kept as a version of
     * Gridbox's own (its editor lists it under Versions and brings it back), then its HTML and settings written and
     * its stylesheet removed, which Gridbox 3 makes again from the new settings at the next view.
     *
     * @return array{done: list<string>, lost: array<string, list<string>>, failed: list<string>, version: string}|string
     *         the result, or the language key of why nothing was done
     */
    public static function convertPage(int $id, int $lockIdle): array|string
    {
        $dir      = JPATH_ROOT . self::DEFAULTS;
        $carousel = json_decode((string) @file_get_contents($dir . 'content-carousel.json'));
        $section  = json_decode((string) @file_get_contents($dir . 'section.json'));
        if (!\is_object($carousel) || !\is_object($section)) {
            return 'COM_MERTOOLS_SLIDERS_NO_GRIDBOX3';
        }

        return self::rewrite($id, $lockIdle, 'COM_MERTOOLS_SLIDERS_', 'MerTools: Content Slider ' . date('Y-m-d H:i:s'), function (string $html, object $items) use ($carousel, $section): ?array {
            $out = SliderCarousel::convert($html, $items, $carousel, $section, (int) floor(microtime(true) * 1000));

            return $out['done'] ? $out : null;
        });
    }

    /**
     * A page changed by $convert, as a version of Gridbox's own first (its editor lists it under Versions and brings
     * it back), then its HTML and settings written and its stylesheet removed, which Gridbox 3 makes again from the
     * new settings at the next view. Not while the page is open in the editor (also by the same user: that editor
     * would save it back) and not over a save made meanwhile.
     *
     * @param string                                   $prefix  of the language keys of why nothing was done (…LOCKED,
     *                                                          …NO_PAGE, …NOTHING, …CHANGED)
     * @param callable(string, object): (array|null)   $convert the page's HTML and settings: ['html', 'items', …] or
     *                                                          null when there is nothing to change
     *
     * @return array|string what $convert gave, with the version's title as "version", or the language key
     */
    public static function rewrite(int $id, int $lockIdle, string $prefix, string $version, callable $convert): array|string
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        if (class_exists(EditLock::class)) {
            try {
                $locks = new EditLock($db);
                if (EditLock::held($locks->get(EditLock::key('', $id)), time(), $lockIdle)) {
                    return $prefix . 'LOCKED';
                }
            } catch (\Throwable $e) {
                // no table of locks: nobody holds one
            }
        }
        $page = $db->setQuery($db->createQuery()->select([$db->quoteName('params'), $db->quoteName('style')])->from($db->quoteName('#__gridbox_pages'))
            ->where($db->quoteName('id') . ' = ' . $id))->loadAssoc();
        $items = json_decode((string) ($page['style'] ?? ''));
        if (!$page || !\is_object($items)) {
            return $prefix . 'NO_PAGE';
        }
        $out = $convert((string) $page['params'], $items);
        if (!$out) {
            return $prefix . 'NOTHING';
        }
        $row = (object) ['title' => $version, 'page_id' => $id, 'html' => $page['params'], 'items' => $page['style']];
        $db->insertObject('#__gridbox_pages_versions', $row);
        // written only where the page is still as it was read (a save meanwhile is not overwritten)
        $query = $db->createQuery()->update($db->quoteName('#__gridbox_pages'))
            ->set($db->quoteName('params') . ' = ' . $db->quote($out['html']))
            ->set($db->quoteName('style') . ' = ' . $db->quote((string) json_encode($out['items'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)))
            ->where($db->quoteName('id') . ' = ' . $id)->where($db->quoteName('style') . ' = ' . $db->quote((string) $page['style']));
        $db->setQuery($query)->execute();
        if ($db->getAffectedRows() !== 1) {
            return $prefix . 'CHANGED';
        }
        @unlink(JPATH_ROOT . self::PAGE_CSS . $id . '.css');

        return $out + ['version' => $version];
    }
}
