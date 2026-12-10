<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Gridbox lists in the administrator: each user's own columns of the product, post and page lists (sorted
 * by any of them), pages pinned to the top of a list, prices, sale prices, stock, SKU and badges edited in
 * the list, the items other folders hold (greyed out), and the Gridbox panel in Joomla's dark mode.
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Joomla\CMS\Extension\ComponentInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Factory\MVCFactory;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\Monitor\ChainedMonitor;
use Joomla\Event\EventInterface;
use Merserwis\Plugin\System\MerTools\Extension\MerTools;
use Merserwis\Plugin\System\MerTools\Gridbox\ListFactory;
use Merserwis\Plugin\System\MerTools\Tool\AdminDark;
use Merserwis\Plugin\System\MerTools\Tool\EditLock;
use Merserwis\Plugin\System\MerTools\Tool\GridboxStamp;
use Merserwis\Plugin\System\MerTools\Tool\History;
use Merserwis\Plugin\System\MerTools\Tool\ListColumns;
use Merserwis\Plugin\System\MerTools\Tool\ListSort;
use Merserwis\Plugin\System\MerTools\Tool\Omnibus;
use Merserwis\Plugin\System\MerTools\Tool\QuietMail;
use Merserwis\Plugin\System\MerTools\Tool\QuietQueue;

final class GridboxLists extends Feature
{
    /**
     * The list of this request: "apps.<id>" (an app's products or posts) or "pages" (single pages); null elsewhere.
     * Gridbox 2: view=apps&id=<id> and view=pages; Gridbox 3: view=app&id=<id>, and view=app alone for the pages.
     */
    private function gridboxList(): ?string
    {
        $input = $this->plugin->app()->getInput();
        if ($input->getCmd('option') !== 'com_gridbox' || $input->getCmd('format', 'html') !== 'html') {
            return null;
        }
        $view = $input->getCmd('view', '');
        $id   = $input->getInt('id', 0);
        if (($view === 'apps' || $view === 'app') && $id > 0) {
            return 'apps.' . $id;
        }

        return $view === 'pages' || ($view === 'app' && GridboxStamp::three()) ? 'pages' : null;
    }

    private function listProfileKey(string $list): string
    {
        return 'mertools.listcols.' . $list;
    }

    /** @return array{order: string[], known: string[]}|null the user's saved columns of a list */
    private function listPrefs(int $userId, string $list): ?array
    {
        $db  = Factory::getContainer()->get(DatabaseInterface::class);
        $raw = $db->setQuery('SELECT profile_value FROM ' . $db->quoteName('#__user_profiles') . ' WHERE user_id = ' . $userId . ' AND profile_key = '
            . $db->quote($this->listProfileKey($list)))->loadResult();
        $prefs = \is_string($raw) ? json_decode($raw, true) : null;

        return \is_array($prefs) && isset($prefs['order']) && \is_array($prefs['order'])
            ? ['order' => array_map('strval', $prefs['order']), 'known' => array_map('strval', (array) ($prefs['known'] ?? []))] : null;
    }

    /** @return int[] the pages the user pinned to the top of a list, the first shown first */
    private function listPins(int $userId, string $list): array
    {
        $db  = Factory::getContainer()->get(DatabaseInterface::class);
        $raw = $db->setQuery('SELECT profile_value FROM ' . $db->quoteName('#__user_profiles') . ' WHERE user_id = ' . $userId . ' AND profile_key = '
            . $db->quote('mertools.listpins.' . $list))->loadResult();
        $pins = \is_string($raw) ? json_decode($raw, true) : null;

        return \is_array($pins) ? \array_slice(array_values(array_filter(array_map('intval', $pins), static fn ($id) => $id > 0)), 0, ListSort::MAX_PINS) : [];
    }

    /** The context of Gridbox's list model (its filters, order and page are kept in the session under it). */
    private function gridboxContext(string $list): ?string
    {
        // Gridbox 3's AppModel is named app.<type> (its pages: app.single), Gridbox 2's apps.<type> and pages
        $three = GridboxStamp::three();
        if ($list === 'pages') {
            return $three ? 'com_gridbox.app.single' : 'com_gridbox.pages';
        }
        $db   = Factory::getContainer()->get(DatabaseInterface::class);
        $type = (string) $db->setQuery('SELECT type FROM ' . $db->quoteName('#__gridbox_app') . ' WHERE id = ' . (int) substr($list, 5))->loadResult();

        return $type === '' ? null : 'com_gridbox.' . ($three ? 'app.' : 'apps.') . strtolower($type);
    }

    /** Gridbox's own order of the list now: [column, direction] (its defaults while none is chosen). */
    private function gridboxOrder(string $context): array
    {
        $app = $this->plugin->app();

        return [strtolower((string) ($app->getUserState($context . '.ordercol') ?: 'id')), strtolower((string) ($app->getUserState($context . '.orderdirn') ?: 'desc'))];
    }

    private ?array $plan = null;

    private bool $planDone = false;

    /**
     * The order of the Gridbox list of this request: the pages the user pinned and the added column it is
     * sorted by (until Gridbox's own sorting is chosen again). Null when there is nothing to order.
     *
     * @return array{list: string, pins: int[], key: ?string, dir: string, expression: ?string}|null
     */
    public function orderPlan(): ?array
    {
        if ($this->planDone) {
            return $this->plan;
        }
        $this->planDone = true;
        $list           = $this->gridboxList();
        $app            = $this->plugin->app();
        if ($list === null || $app->getInput()->getCmd('layout', '') === 'modal' || $app->getInput()->getCmd('tmpl', '') === 'component') {
            return null;
        }
        $pinsOn = (int) $this->plugin->params->get('list_pins', 1) === 1;
        $sortOn = (int) $this->plugin->params->get('list_columns', 1) === 1;
        $user   = $app->getIdentity();
        if ((!$pinsOn && !$sortOn) || !$user || $user->guest || !$user->authorise('core.manage', 'com_gridbox')) {
            return null;
        }
        try {
            $pins       = $pinsOn ? $this->listPins((int) $user->id, $list) : [];
            $key        = null;
            $dir        = 'asc';
            $expression = null;
            $state      = $sortOn ? $app->getUserState('mertools.listsort.' . $list) : null;
            if (\is_array($state) && isset($state['key'], $state['base'])) {
                $context = $this->gridboxContext($list);
                $prefs   = $this->listPrefs((int) $user->id, $list);
                // sorted by Gridbox again (its order changed since), or the column hidden: Gridbox's order
                if ($context === null || $this->gridboxOrder($context) !== $state['base'] || !\in_array($state['key'], $prefs['order'] ?? [], true)) {
                    $app->setUserState('mertools.listsort.' . $list, null);
                } else {
                    $expression = $this->sortExpression($list, (string) $state['key']);
                    $key        = $expression === null ? null : (string) $state['key'];
                    $dir        = ($state['dir'] ?? '') === 'desc' ? 'desc' : 'asc';
                }
            }
        } catch (\Throwable $e) {
            return null;
        }
        if (!$pins && $key === null) {
            return null;
        }

        return $this->plan = ['list' => $list, 'pins' => $pins, 'key' => $key, 'dir' => $dir, 'expression' => $expression];
    }

    /** The SQL value of an added column of a list to sort by; null when the list has no such column. */
    private function sortExpression(string $list, string $key): ?string
    {
        if (!ListSort::sortable($key) || ($list === 'pages' && \in_array($key, ['tags', 'sale_price', 'min', 'badges', 'variants'], true))) {
            return null;
        }
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $field = [];
        if (str_starts_with($key, 'field_')) {
            $field = $list === 'pages' ? null : $db->setQuery('SELECT id, label, field_type, options FROM ' . $db->quoteName('#__gridbox_fields') . ' WHERE id = '
                . (int) substr($key, 6) . ' AND app_id = ' . (int) substr($list, 5))->loadAssoc();
            if (!$field) {
                return null;
            }
        }
        $history = $key === 'creator' && \in_array($db->replacePrefix(History::TABLE), $db->getTableList(), true);

        return ListSort::expression($key, $field, static fn (string $v) => $db->quote($v), $history);
    }

    /**
     * Gridbox's component booted for a list with something to order: its MVC factory makes MerTools'
     * list models, which put the pinned pages first and sort by the chosen added column.
     */
    public function bootGridbox(EventInterface $event): void
    {
        if ($event->getArgument('type') !== ComponentInterface::class || $event->getArgument('extensionName') !== 'gridbox'
            || !$this->plugin->app()->isClient('administrator')) {
            return;
        }
        $plan = $this->orderPlan();
        if ($plan === null) {
            return;
        }
        $container = $event->getArgument('container');
        if (!\is_object($container) || !method_exists($container, 'has') || !$container->has(MVCFactoryInterface::class)) {
            return;
        }
        ListFactory::$plan = ['pins' => $plan['pins'], 'expression' => $plan['expression'], 'dir' => $plan['dir']];
        $container->extend(MVCFactoryInterface::class, static fn ($factory) => $factory instanceof MVCFactory && !$factory instanceof ListFactory
            ? ListFactory::from($factory) : $factory);
    }

    /** A page pinned to the top of a list, or unpinned (for the user, as the columns). */
    public function listPin(): array
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $list  = $input->getString('list', '');
        $id    = $input->getInt('id', 0);
        if (!preg_match('/^(apps\.\d{1,9}|pages)$/', $list) || $id <= 0) {
            return ['success' => false, 'message' => 'list'];
        }
        $userId = (int) $app->getIdentity()->id;
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $key    = $db->quote('mertools.listpins.' . $list);
        // read and written under a lock: two pins at the same moment (two tabs) would otherwise lose one
        $lock = $db->quote('mertools.pins.' . $userId . '.' . $list);
        if (!(int) $db->setQuery('SELECT GET_LOCK(' . $lock . ', 5)')->loadResult()) {
            return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_ERROR')];
        }
        try {
            $pins = ListSort::pin($this->listPins($userId, $list), $id, $input->getInt('pin', 1) === 1);
            $db->setQuery('DELETE FROM ' . $db->quoteName('#__user_profiles') . ' WHERE user_id = ' . $userId . ' AND profile_key = ' . $key)->execute();
            if ($pins) {
                $db->setQuery('INSERT INTO ' . $db->quoteName('#__user_profiles') . ' (user_id, profile_key, profile_value, ordering) VALUES (' . $userId . ', ' . $key
                    . ', ' . $db->quote(json_encode($pins)) . ', 0)')->execute();
            }
        } finally {
            $db->setQuery('SELECT RELEASE_LOCK(' . $lock . ')')->loadResult();
        }

        return ['success' => true, 'pinned' => \in_array($id, $pins, true)];
    }

    /** A list sorted by an added column (empty key: Gridbox's order again); from its first page. */
    public function listSort(): array
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $list  = $input->getString('list', '');
        $key   = $input->getCmd('key', '');
        if (!preg_match('/^(apps\.\d{1,9}|pages)$/', $list) || ($key !== '' && !ListSort::sortable($key))) {
            return ['success' => false, 'message' => 'list'];
        }
        $context = $this->gridboxContext($list);
        if ($context === null) {
            return ['success' => false, 'message' => 'list'];
        }
        // the order dragged by hand (Gridbox's "custom order") is switched off, as Gridbox's own button does:
        // a list in that order is never sorted
        if ($key !== '' && $this->gridboxOrder($context)[0] === 'order_list') {
            $app->setUserState($context . '.ordercol', 'id');
            $app->setUserState($context . '.orderdirn', 'desc');
        }
        $app->setUserState('mertools.listsort.' . $list, $key === '' ? null
            : ['key' => $key, 'dir' => $input->getCmd('dir', '') === 'desc' ? 'desc' : 'asc', 'base' => $this->gridboxOrder($context)]);
        $app->setUserState($context . '.limitstart', 0);

        return ['success' => true];
    }

    /**
     * The Gridbox list as the user arranged it: Gridbox's columns in the chosen order (hidden ones out),
     * the added columns, and the cells of price, sale price, stock and SKU editable in place. In a
     * folder, the products (posts) added to it whose main folder is another one are listed after its
     * own, greyed out: Gridbox lists an item only in its main folder.
     */
    public function listColumns(): void
    {
        $list = $this->gridboxList();
        if ($list === null) {
            return;
        }
        $app       = $this->plugin->app();
        $input     = $app->getInput();
        $columnsOn = (int) $this->plugin->params->get('list_columns', 1) === 1;
        $category  = str_starts_with($list, 'apps.') && $input->getCmd('layout', '') !== 'modal' ? $input->getInt('category', 0) : 0;
        $ghostsOn  = $category > 0 && (int) $this->plugin->params->get('list_ghosts', 1) === 1;
        $pinsOn    = (int) $this->plugin->params->get('list_pins', 1) === 1 && $input->getCmd('layout', '') !== 'modal';
        if (!$columnsOn && !$ghostsOn && !$pinsOn) {
            return;
        }
        $user = $app->getIdentity();
        if (!$user || !$user->authorise('core.manage', 'com_gridbox')) {
            return;
        }
        $body   = (string) $app->getBody();
        $bounds = ListColumns::tableBounds($body);
        if (!$bounds) {
            return;
        }
        [$start, $end] = $bounds;
        $table = substr($body, $start, $end - $start);
        $head  = ListColumns::headCells($table);
        if (!$head) {
            return;
        }
        $ids     = preg_match_all('/name="cid\[\]" value="(\d+)"/', $table, $m) ? array_map('intval', $m[1]) : [];
        $builtin = array_column($head, 'key');
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $this->plugin->loadLanguage();

        try {
            $appId   = str_starts_with($list, 'apps.') ? (int) substr($list, 5) : 0;
            $appType = $appId ? (string) $db->setQuery('SELECT type FROM ' . $db->quoteName('#__gridbox_app') . ' WHERE id = ' . $appId)->loadResult() : 'single';
            $product = $appType === 'products';

            // the items of other folders added to this one: listed on the last page of the list
            $ghosts   = $ghostsOn ? $this->ghostItems($appId, $appType, $category) : [];
            $lastPage = ListColumns::lastPage(substr($body, $end, 6000));
            if ((!$ids && !$ghosts) || (!$columnsOn && !$ghosts && !$pinsOn)) {
                return;
            }

            // the columns MerTools can add to this list
            $extra = [];
            if (!$columnsOn) {
                // only the ghosts: Gridbox's columns as they are
            } elseif ($product) {
                $extra['sale_price'] = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_SALE_PRICE');
                $extra['min']        = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_MIN');
                $extra['badges']     = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_BADGES');
                $extra['variants']   = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_VARIANTS');
            }
            // the tags of the posts and products (single pages have none)
            if ($columnsOn && $appId) {
                $extra['tags'] = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_TAGS');
            }
            // the Joomla user who made the page: in Gridbox's column "Author" where the list has it (blogs), else as a column of its own
            if ($columnsOn && !\in_array('author', $builtin, true)) {
                $extra['creator'] = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_CREATOR');
            }
            foreach ($columnsOn ? ['created' => 'CREATED', 'end_publishing' => 'END_PUBLISHING'] : [] as $key => $label) {
                if (!\in_array($key, $builtin, true)) {
                    $extra[$key] = Text::_('PLG_SYSTEM_MERTOOLS_LIST_COL_' . $label);
                }
            }
            $fields       = [];
            $hiddenFields = self::hiddenFields((string) $this->plugin->params->get('list_fields_hidden', self::LIST_FIELDS_HIDDEN));
            if ($appId && $columnsOn) {
                foreach ($db->setQuery('SELECT id, label, field_type, options FROM ' . $db->quoteName('#__gridbox_fields') . ' WHERE app_id = ' . $appId
                    . ' AND field_type IN (\'text\', \'textarea\', \'select\', \'radio\', \'checkbox\', \'url\', \'email\', \'number\', \'date\', \'price\', \'time\')'
                    . ' ORDER BY order_list, id')->loadAssocList() ?: [] as $field) {
                    // a field without a real name (empty, "." …) or hidden in the settings is not offered
                    if (!self::fieldOffered($field, $hiddenFields)) {
                        continue;
                    }
                    $fields[(int) $field['id']] = $field;
                    $extra['field_' . (int) $field['id']] = trim((string) $field['label']) ?: '#' . (int) $field['id'];
                }
            }

            $prefs   = $columnsOn ? $this->listPrefs((int) $user->id, $list) : null;
            $visible = ListColumns::visible($builtin, array_keys($extra), $prefs['order'] ?? null, $prefs['known'] ?? []);
            $shown   = array_flip($visible);

            // the data of the shown rows, only for the columns shown (and the editable cells)
            $ghostIds = $lastPage ? array_keys($ghosts) : [];
            $in       = implode(',', array_merge($ids, $ghostIds) ?: [0]);
            $pages = [];
            foreach ($db->setQuery('SELECT id, created, end_publishing, featured, language, user_id FROM ' . $db->quoteName('#__gridbox_pages') . ' WHERE id IN (' . $in . ')')->loadAssocList() ?: [] as $row) {
                $pages[(int) $row['id']] = $row;
            }
            $creators = (isset($shown['author']) || isset($shown['creator'])) && $columnsOn ? $this->creators($pages) : [];
            $products = [];
            if ($product) {
                foreach ($db->setQuery('SELECT product_id, price, sale_price, stock, sku, min, variations FROM ' . $db->quoteName('#__gridbox_store_product_data')
                    . ' WHERE product_id IN (' . $in . ') ORDER BY id')->loadAssocList() ?: [] as $row) {
                    $products[(int) $row['product_id']] ??= $row;
                }
            }
            $badges    = [];
            $allBadges = [];
            if ($product) {
                foreach ($db->setQuery('SELECT id, title, color, type FROM ' . $db->quoteName('#__gridbox_store_badges') . ' ORDER BY id')->loadAssocList() ?: [] as $badge) {
                    $allBadges[(int) $badge['id']] = $badge;
                }
            }
            if (isset($shown['badges'])) {
                foreach ($db->setQuery('SELECT product_id, badge_id FROM ' . $db->quoteName('#__gridbox_store_badges_map') . ' WHERE product_id IN (' . $in
                    . ') ORDER BY order_list, id')->loadRowList() ?: [] as [$pid, $bid]) {
                    if (isset($allBadges[(int) $bid])) {
                        $badges[(int) $pid][] = (int) $bid;
                    }
                }
            }
            $tags = [];
            if (isset($shown['tags'])) {
                foreach ($db->setQuery('SELECT m.page_id, t.title FROM ' . $db->quoteName('#__gridbox_tags_map') . ' AS m INNER JOIN ' . $db->quoteName('#__gridbox_tags')
                    . ' AS t ON t.id = m.tag_id WHERE m.page_id IN (' . $in . ') ORDER BY t.title')->loadRowList() ?: [] as [$pid, $title]) {
                    $tags[(int) $pid][] = (string) $title;
                }
            }
            $values = [];
            $wanted = array_filter(array_keys($fields), static fn ($id) => isset($shown['field_' . $id]));
            if ($wanted) {
                foreach ($db->setQuery('SELECT page_id, field_id, value FROM ' . $db->quoteName('#__gridbox_page_fields') . ' WHERE page_id IN (' . $in . ') AND field_id IN ('
                    . implode(',', $wanted) . ')')->loadRowList() ?: [] as [$pid, $fid, $value]) {
                    $values[(int) $pid][(int) $fid] = (string) $value;
                }
            }
        } catch (\Throwable $e) {
            return;
        }

        $currency = $this->plugin->storeCurrency();
        $edit     = (int) $this->plugin->params->get('list_quickedit', 1) === 1 && $user->authorise('core.edit', 'com_gridbox');
        $esc      = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        $date     = static fn ($v) => ($v === '' || $v === null || str_starts_with((string) $v, '0000')) ? '' : HTMLHelper::_('date', (string) $v, 'd.m.Y H:i', false);

        $creator   = static fn (array $c) => '<span class="mt-author' . ($c['known'] ? '' : ' mt-author-guess') . '" title="' . $esc($c['tip']) . '">' . $esc($c['name']) . '</span>';
        $extraCell = function (string $key, int $id) use ($pages, $products, $badges, $allBadges, $values, $fields, $currency, $esc, $date, $creators, $creator, $tags): string {
            $page = $pages[$id] ?? [];
            switch ($key) {
                case 'tags':
                    return implode(' ', array_map(static fn ($t) => '<span class="mt-tag">' . $esc($t) . '</span>', $tags[$id] ?? []));
                case 'creator':
                    return isset($creators[$id]) ? $creator($creators[$id]) : '';
                case 'sale_price':
                    return $esc(ListColumns::money((string) ($products[$id]['sale_price'] ?? ''), $currency));
                case 'min':
                    return $esc((string) ($products[$id]['min'] ?? ''));
                case 'created':
                case 'end_publishing':
                    return $esc($date($page[$key] ?? ''));
                case 'badges':
                    return self::badgesHtml($badges[$id] ?? [], $allBadges, $products[$id] ?? []);
                case 'variants':
                    if (!isset($products[$id])) {
                        return '';
                    }

                    return $esc(Text::_(self::hasVariants((string) $products[$id]['variations']) ? 'JYES' : 'JNO'));
            }
            if (str_starts_with($key, 'field_')) {
                $fid = (int) substr($key, 6);

                return $esc(self::fieldText($fields[$fid] ?? [], $values[$id][$fid] ?? ''));
            }

            return '';
        };
        $ghostSet = array_flip($ghostIds);
        $plan     = $this->orderPlan();
        $pinned   = array_flip($plan['pins'] ?? []);
        $pinText  = [Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_PIN'), Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_UNPIN')];
        $decorate = function (string $key, string $cell, int $id) use ($products, $badges, $edit, $ghostSet, $creators, $creator, $pinsOn, $pinned, $pinText, $esc): string {
            if ($key === 'title' && $pinsOn && !isset($ghostSet[$id])) {
                // the pin before the title: pinned pages are listed first
                $on   = isset($pinned[$id]);
                $cell = preg_replace('/^<td\b[^>]*>/', '$0<button type="button" class="mt-pin" data-mt-pin="' . $id . '" aria-pressed="' . ($on ? 'true' : 'false')
                    . '" title="' . $esc($pinText[$on ? 1 : 0]) . '" aria-label="' . $esc($pinText[$on ? 1 : 0]) . '"><svg viewBox="0 0 24 24" width="15" height="15" aria-hidden="true">'
                    . '<path d="M16 3l5 5-3 1-4 4 1 5-2 2-4-4-5 5H3v-1l5-5-4-4 2-2 5 1 4-4z" fill="currentColor"/></svg></button>', $cell, 1) ?? $cell;
            }
            if ($key === 'author' && isset($creators[$id])) {
                // after Gridbox's own authors (avatars only): the Joomla user who made the page
                return preg_replace('#</td>$#', $creator($creators[$id]) . '</td>', $cell, 1) ?? $cell;
            }
            if (isset($ghostSet[$id])) {
                return $cell;
            }
            if ($edit && $key === 'badges' && isset($products[$id])) {
                return ListColumns::withAttributes($cell, ['data-mt-badges' => $id, 'data-mt-raw' => implode(',', $badges[$id] ?? []), 'tabindex' => '0']);
            }
            if (!$edit || !isset(ListColumns::EDITABLE[$key]) || !isset($products[$id])) {
                return $cell;
            }
            $row  = $products[$id];
            $attr = ['data-mt-edit' => $key, 'data-mt-id' => $id, 'data-mt-raw' => (string) ($row[$key] ?? ''), 'tabindex' => '0'];
            if ($key === 'price' && self::hasVariants((string) $row['variations'])) {
                $attr['data-mt-variants'] = '1';
            }

            return ListColumns::withAttributes($cell, $attr);
        };
        if ($ghosts) {
            $rows = '';
            foreach ($ghostIds as $gid) {
                $rows .= '<tr class="mt-ghost">' . implode('', array_map(fn ($key) => $this->ghostCell($key, $ghosts[$gid], $products[$gid] ?? [], $appId, $currency),
                    $builtin)) . '</tr>';
            }
            $note  = Text::sprintf($lastPage ? 'PLG_SYSTEM_MERTOOLS_LIST_GHOSTS_HEAD' : 'PLG_SYSTEM_MERTOOLS_LIST_GHOSTS_LATER', \count($ghosts));
            $rows  = '<tr class="mt-ghost-head"><td colspan="' . \count($visible) . '">' . $esc($note) . '</td></tr>' . $rows;
            $close = strrpos($table, '</table>');
            $table = substr($table, 0, $close) . '<tbody class="mt-ghosts">' . $rows . '</tbody>' . substr($table, $close);
        }
        if ($columnsOn || $pinsOn) {
            $table = ListColumns::apply($table, $visible, $extra, $extraCell, $decorate);
        }
        if ($columnsOn) {
            $table = self::sortHeads($table, $plan['key'] ?? null, $plan['dir'] ?? 'asc', Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_SORT'));
        }

        // the columns window: Gridbox's columns (labels from its head), then the added ones
        $columns = [];
        $labels  = array_column($head, 'label', 'key');
        foreach (array_merge($builtin, array_keys($extra)) as $key) {
            if ($key === 'select') {
                continue;
            }
            $columns[] = ['key' => $key, 'label' => $labels[$key] ?? $extra[$key] ?? $key, 'visible' => isset($shown[$key]), 'locked' => $key === 'title',
                'added' => isset($extra[$key])];
        }
        usort($columns, static function ($a, $b) use ($visible) {
            $ia = array_search($a['key'], $visible, true);
            $ib = array_search($b['key'], $visible, true);

            return ($ia === false ? 1000 : $ia) <=> ($ib === false ? 1000 : $ib);
        });
        $texts = [];
        foreach (['BUTTON', 'TITLE', 'HINT', 'SAVE', 'RESET', 'CANCEL', 'UP', 'DOWN', 'ADDED', 'SAVING', 'ERROR', 'EDIT_HINT', 'VARIANTS', 'SAVED', 'EMPTY_SALE',
            'BADGES_TITLE', 'BADGES_NONE', 'PIN', 'UNPIN'] as $k) {
            $texts[$k] = Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_' . $k);
        }
        $edit   = $edit && $columnsOn;
        $config = ['url' => Uri::base(true) . '/index.php', 'token' => Session::getFormToken(), 'list' => $list, 'builtin' => array_values(array_diff($builtin, ['select'])),
            'columns' => $columns, 'edit' => $edit, 'texts' => $texts, 'sort' => ['key' => $plan['key'] ?? null, 'dir' => $plan['dir'] ?? 'asc'],
            'badges' => array_values(array_map(static fn ($b) => ['id' => (int) $b['id'], 'label' => self::badgeLabel($b), 'color' => (string) $b['color']], $allBadges))];
        $tools  = !$columnsOn ? '' : '<div class="mt-list-tools"><button type="button" class="mt-cols-btn" data-mt-columns><span aria-hidden="true">☰</span> ' . $esc($texts['BUTTON']) . '</button>'
            . ($edit && $product ? '<span class="mt-list-hint">' . $esc(Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_EDIT_HINT_BADGES')) . '</span>' : '') . '</div>';
        $body = substr($body, 0, $start) . $tools . $table . substr($body, $end);
        $tail = '<style>' . self::LIST_CSS . self::POPUP_CSS . ($ghosts ? self::GHOST_CSS : '') . '</style><script type="application/json" id="mertools-lists-config">'
            . json_encode($config, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script><script src="' . Uri::root(true)
            . '/media/plg_system_mertools/js/mertools-lists' . (JDEBUG ? '' : '.min') . '.js?' . MerTools::VERSION . '" defer></script>';
        $pos  = strripos($body, '</body>');
        $app->setBody($pos === false ? $body . $tail : substr($body, 0, $pos) . $tail . substr($body, $pos));
    }

    /**
     * Gridbox's media manager (in the panel and in the editor): files dropped on it from the computer
     * are uploaded to the folder open in it, through Gridbox's own upload field; with Size on upload on,
     * its uploads say the page they came from (mt_ref: the address of the editor or panel it is open in),
     * also where the site sends no Referer; its window resized by dragging its edges (media_resize).
     */
    public function mediaDropScript(): void
    {
        $app  = $this->plugin->app();
        $drop = (bool) (int) $this->plugin->params->get('media_drop', 1);
        $ref  = $this->plugin->compress()->boxes() !== [];
        $size = (bool) (int) $this->plugin->params->get('media_resize', 1);
        if ((!$drop && !$ref && !$size) ||$app->getInput()->getCmd('option') !== 'com_gridbox') {
            return;
        }
        $user = $app->getIdentity();
        $body = (string) $app->getBody();
        // Gridbox's uploader (2: ba-uploader.js; 3: its media manager, in the same form of upload)
        if (!$user || $user->guest || (!str_contains($body, 'com_gridbox/assets/js/ba-uploader.js') && !str_contains($body, 'id="file-upload-form"'))) {
            return;
        }
        $this->plugin->loadLanguage();
        $cfg  = ['drop' => $drop, 'ref' => $ref, 'resize' => $size,
            'texts' => ['DROP' => Text::_('PLG_SYSTEM_MERTOOLS_MEDIA_DROP'), 'FOLDER' => Text::_('PLG_SYSTEM_MERTOOLS_MEDIA_DROP_FOLDER')]];
        $tail = '<script type="application/json" id="mertools-media-config">' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
            . '</script><script src="' . Uri::root(true) . '/media/plg_system_mertools/js/mertools-media' . (JDEBUG ? '' : '.min') . '.js?' . MerTools::VERSION . '" defer></script>';
        $pos  = strripos($body, '</body>');
        $app->setBody($pos === false ? $body . $tail : substr($body, 0, $pos) . $tail . substr($body, $pos));
    }

    /**
     * Gridbox's list of orders: a button in its toolbar gives the orders ticked one status (and one
     * comment) at once, each through Gridbox's own change of a status (orders.updateStatus: its history,
     * its e-mail, stock and promo codes), one after another, and marks them read as Gridbox's opening of
     * an order does (orders.getOrder), also without a status (mertools-orders.js). Only where Gridbox
     * shows its own button to apply a status (the right to edit in Gridbox).
     */
    public function ordersBulkScript(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        if (!(int) $this->plugin->params->get('orders_bulk_status', 1) || $input->getCmd('option') !== 'com_gridbox'
            || $input->getCmd('view') !== 'orders' || $input->getCmd('format', 'html') !== 'html') {
            return;
        }
        $body = (string) $app->getBody();
        // Gridbox 2's window of the status of orders; Gridbox 3 has none, the script makes its own from the one of a comment
        if (!(str_contains($body, 'id="orders-status-modal"') && str_contains($body, 'apply-order-status'))
            && !(str_contains($body, 'id="view-order-modal"') && str_contains($body, 'id="add-comment-dialog"'))) {
            return;
        }
        $this->plugin->loadLanguage();
        $texts = [];
        foreach (['BUTTON', 'TITLE', 'WORKING', 'DONE', 'FAILED', 'READ', 'READING', 'READ_DONE', 'READ_FAILED', 'MAIL',
            'SELECT_UNREAD', 'UNREAD', 'UNREAD_DONE', 'UNREAD_FAILED', 'READ_ALL', 'READ_ALL_ASK', 'READ_ALL_FAILED', 'PDF', 'PDF_WORKING', 'PDF_FAILED'] as $key) {
            $texts[$key] = Text::_('PLG_SYSTEM_MERTOOLS_ORDERS_BULK_' . $key);
        }
        $db   = Factory::getContainer()->get(DatabaseInterface::class);
        // the new orders Gridbox counts in its menu
        $new  = (int) $db->setQuery('SELECT COUNT(*) FROM ' . $db->quoteName('#__gridbox_store_orders') . ' WHERE unread = 1 AND published = 1')->loadResult();
        $cfg  = ['texts' => $texts, 'url' => Uri::base(true) . '/index.php', 'token' => Session::getFormToken(), 'unread' => $new];
        // the buttons (divs) spaced as Joomla's own (Atum: .75rem before each joomla-toolbar-button but the
        // first), as a gap: none before the first button of a wrapped row, which starts under Delete
        $nonce = (string) $app->get('csp_nonce', '');
        $tail = '<style' . ($nonce === '' ? '' : ' nonce="' . htmlspecialchars($nonce, ENT_QUOTES) . '"') . '>'
            . '.subhead #toolbar{column-gap:.75rem}.subhead #toolbar>*{margin-inline-start:0}</style>'
            . '<script type="application/json" id="mertools-orders-config">' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
            . '</script><script src="' . Uri::root(true) . '/media/plg_system_mertools/js/mertools-orders' . (JDEBUG ? '' : '.min') . '.js?' . MerTools::VERSION . '" defer></script>';
        $pos  = strripos($body, '</body>');
        $app->setBody($pos === false ? $body . $tail : substr($body, 0, $pos) . $tail . substr($body, $pos));
    }

    /**
     * The status of many orders without their e-mails (the box Send the customer an e-mail unticked):
     * Gridbox's own change of a status (orders.updateStatus, its history, stock, promo codes) asked with
     * mertools_quiet, whose e-mails then go nowhere — Joomla's mailer of this request is one that sends
     * nothing (QuietMail), so every Factory::getMailer() of Gridbox's gets a copy of it. Gridbox has no
     * event of its own before its e-mails. Its notifications with a delay are put in a queue instead
     * (#__gridbox_email_delay), sent later by another request: the rows this request inserted there
     * (noted by QuietQueue) go when it ends (Gridbox's task ends with exit), not one another request
     * queued meanwhile for the same order. POST, the form token and the right to edit.
     */
    public function ordersQuietMail(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        if ($input->getCmd('option') !== 'com_gridbox' || $input->getCmd('task') !== 'orders.updateStatus' || $input->post->getInt('mertools_quiet', 0) !== 1
            || !(int) $this->plugin->params->get('orders_bulk_status', 1) || $input->getMethod() !== 'POST') {
            return;
        }
        $user = $app->getIdentity();
        if (!$user || !$user->authorise('core.edit', 'com_gridbox') || !Session::checkToken('post')) {
            // asked without e-mails and not allowed so: nothing changed rather than e-mails sent
            $this->plugin->sendJson(['success' => false, 'message' => Text::_('JERROR_ALERTNOAUTHOR')], 403);
        }
        Factory::$mailer = new QuietMail(true);
        $id    = $input->post->getInt('id', 0);
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $noted = new QuietQueue($db, $db->replacePrefix('#__gridbox_email_delay'));
        $chain = new ChainedMonitor();
        if ($db->getMonitor()) {
            $chain->addMonitor($db->getMonitor()); // Joomla's debug, if on, as before
        }
        $chain->addMonitor($noted);
        $db->setMonitor($chain);
        register_shutdown_function(static function () use ($db, $noted, $id): void {
            if (!$noted->ids) {
                return;
            }
            try {
                $db->setQuery('DELETE FROM ' . $db->quoteName('#__gridbox_email_delay') . ' WHERE order_id = ' . $id
                    . ' AND id IN (' . implode(',', $noted->ids) . ')')->execute();
            } catch (\Throwable $e) {
            }
        });
    }

    /**
     * All the new orders marked read at once (the button Mark all as read of the list of orders), as
     * Gridbox's opening of an order does each: the ones Gridbox counts in its menu. Answers how many.
     */
    public function ordersReadAll(): array
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $table = $db->quoteName('#__gridbox_store_orders');
        $db->setQuery('UPDATE ' . $table . ' SET unread = 0 WHERE unread = 1 AND published = 1')->execute();

        return ['success' => true, 'count' => (int) $db->getAffectedRows()];
    }

    /**
     * Orders marked unread again (the button Mark as unread of the list of orders), as new ones are: their
     * rows grey, counted on the shop's icon in Gridbox's menu. Answers with the orders that were read.
     */
    public function ordersUnread(): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $this->plugin->app()->getInput()->post->getString('ids', ''))), fn ($v) => $v > 0)));
        if (!$ids) {
            return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_ERROR')];
        }
        $db   = Factory::getContainer()->get(DatabaseInterface::class);
        $list = implode(',', $ids);
        $read = array_map('intval', $db->setQuery('SELECT id FROM ' . $db->quoteName('#__gridbox_store_orders') . ' WHERE id IN (' . $list . ') AND unread = 0')->loadColumn());
        if ($read) {
            $db->setQuery('UPDATE ' . $db->quoteName('#__gridbox_store_orders') . ' SET unread = 1 WHERE id IN (' . implode(',', $read) . ')')->execute();
        }

        return ['success' => true, 'ids' => $read];
    }

    /**
     * Gridbox's dashboard: its sales statistics open in the range of dates last chosen (day, week,
     * month, year, or own dates with them) instead of always the day — kept in the browser
     * (mertools-dashboard.js).
     */
    public function dashboardScript(): void
    {
        $app = $this->plugin->app();
        if (!(int) $this->plugin->params->get('dash_range', 1) || $app->getInput()->getCmd('option') !== 'com_gridbox'
            || $app->getInput()->getCmd('format', 'html') !== 'html') {
            return;
        }
        $body = (string) $app->getBody();
        // the period of the statistics: Gridbox 2 ba-store-statistic-select, 3 ba-stats-select
        if (!str_contains($body, 'ba-store-statistic-select') && !str_contains($body, 'ba-stats-select')) {
            return;
        }
        $tail = '<script src="' . Uri::root(true) . '/media/plg_system_mertools/js/mertools-dashboard' . (JDEBUG ? '' : '.min') . '.js?' . MerTools::VERSION . '" defer></script>';
        $pos  = strripos($body, '</body>');
        $app->setBody($pos === false ? $body . $tail : substr($body, 0, $pos) . $tail . substr($body, $pos));
    }

    /**
     * The Gridbox panel in Joomla's dark mode: the dark twin of Gridbox's stylesheet (and of MerTools'
     * own boxes in it), applied only while Atum shows the administrator dark — chosen in its template
     * style, by the user, or by the system's setting. Made once per Gridbox stylesheet, kept in
     * media/mertools-admin; written into the page when that folder cannot be written.
     */
    public function darkPanel(): void
    {
        $app      = $this->plugin->app();
        $input    = $app->getInput();
        $document = $app->getDocument();
        // Gridbox 3 has a dark scheme of its own (by Atum's data-bs-theme): only MerTools' boxes need a twin, always (the
        // setting, hidden there, is Gridbox 2's); its stylesheet of Gridbox 2, left behind by the update, is not the panel's any more
        $three = GridboxStamp::three();
        if ((!$three && (int) $this->plugin->params->get('list_dark', 1) !== 1) || $input->getCmd('option') !== 'com_gridbox' || !$document
            || $document->getType() !== 'html' || $input->getCmd('tmpl', '') === 'component') {
            return;
        }
        $user = $app->getIdentity();
        $source = JPATH_ADMINISTRATOR . '/components/com_gridbox/assets/css/ba-admin.css';
        if (!$user || $user->guest || (!$three && !is_file($source))) {
            return;
        }
        $gridbox = $three ? '' : (string) file_get_contents($source);
        $key     = substr(md5(($three ? '3' : filemtime($source) . ':' . filesize($source)) . ':' . MerTools::VERSION), 0, 12);
        $dir     = JPATH_ROOT . '/media/mertools-admin';
        $file    = $dir . '/gridbox-dark-' . $key . '.css';
        if (!is_file($file)) {
            $css = ($gridbox === '' ? '' : AdminDark::css($gridbox)) . AdminDark::css(self::LIST_CSS . self::POPUP_CSS . self::GHOST_CSS . EditHistory::HISTORY_CSS)
                . AdminDark::scope('.mt-hist-table th,.mt-hist-total,.mt-hist-id,.mt-hist-client') . '{color:#9aa4b2}'
                . AdminDark::scope('.mt-hist-table th,.mt-hist-table td,.mt-hist-head') . '{border-color:#36404d}'
                . AdminDark::scope('dialog.mt-hist-dlg') . '{background:#1d2229}' . AdminDark::scope('.mt-hist-head button') . '{color:inherit}'
                . AdminDark::scope('.mt-drop') . '{background:rgba(23,31,46,.95)}' . AdminDark::scope('.mt-drop div,.mt-drop small') . '{color:#bfdbfe}'
                . AdminDark::scope('.mt-pin[aria-pressed="true"],.mt-pin:hover,th.mt-sortable:hover,th.mt-sorted .mt-sort-mark') . '{color:#7cb4f5}'
                . AdminDark::scope('tr:has(.mt-pin[aria-pressed="true"]) > td') . '{background-color:#1f2a3a}'
                . ($gridbox === '' ? '' : AdminDark::inactive($gridbox));
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            $tmp = $file . '.' . getmypid() . '.tmp';
            if (!is_dir($dir) || @file_put_contents($tmp, $css) === false || !@rename($tmp, $file)) {
                @unlink($tmp);
                $document->addStyleDeclaration($css);

                return;
            }
            // the twins of earlier Gridbox or MerTools versions
            foreach (glob($dir . '/gridbox-dark-*.css') ?: [] as $old) {
                if ($old !== $file) {
                    @unlink($old);
                }
            }
        }
        $document->addStyleSheet(Uri::root(true) . '/media/mertools-admin/' . basename($file));
    }

    /**
     * The heads of the added columns that can be sorted by made clickable, the one sorted by marked;
     * while the list is sorted by one of them, Gridbox's mark of its own sorted column goes.
     */
    public static function sortHeads(string $table, ?string $sorted, string $dir, string $tip): string
    {
        $headEnd = strpos($table, '</thead>');
        if ($headEnd === false) {
            return $table;
        }
        $head = substr($table, 0, $headEnd);
        $head = preg_replace_callback('#<th class="mt-col-head mt-col-([a-z_0-9]+)"><span>(.*?)</span></th>#', static function ($m) use ($sorted, $dir, $tip): string {
            if (!ListSort::sortable($m[1])) {
                return $m[0];
            }
            $on   = $m[1] === $sorted;
            $mark = $on ? ($dir === 'desc' ? '▼' : '▲') : '↕';

            return '<th class="mt-col-head mt-col-' . $m[1] . ' mt-sortable' . ($on ? ' mt-sorted' : '') . '" data-mt-sort="' . $m[1] . '"'
                . ($on ? ' data-mt-dir="' . ($dir === 'desc' ? 'desc' : 'asc') . '" aria-sort="' . ($dir === 'desc' ? 'descending' : 'ascending') . '"' : '')
                . ' tabindex="0" title="' . htmlspecialchars($tip, ENT_QUOTES, 'UTF-8') . '"><span>' . $m[2] . '</span><span class="mt-sort-mark" aria-hidden="true">' . $mark . '</span></th>';
        }, $head) ?? $head;
        if ($sorted !== null && str_contains($head, 'mt-sorted')) {
            $head = preg_replace_callback('#<th\b[^>]*>#', static fn ($m) => str_contains($m[0], 'mt-col-head') ? $m[0]
                : (preg_replace('/(class="[^"]*?)\bactive\b/', '$1', $m[0]) ?? $m[0]), $head) ?? $head;
        }

        return $head . substr($table, $headEnd);
    }

    /** the columns window and the badges window (shown over the list) */
    public const POPUP_CSS = '.mt-cols-pop{position:absolute;z-index:10000;background:#fff;color:#1f2328;border:1px solid #d1d5db;border-radius:8px;'
        . 'box-shadow:0 12px 40px rgba(0,0,0,.18);padding:12px;width:340px;max-height:70vh;overflow:auto;font-size:13px}.mt-cols-pop h4{margin:0 0 4px;font-size:15px;color:inherit}'
        . '.mt-cols-pop p{margin:0 0 8px;color:#6b7280;font-size:12px}.mt-cols-row{display:flex;align-items:center;gap:6px;padding:4px 2px;border-bottom:1px solid #f3f4f6}'
        . '.mt-cols-row label{flex:1;display:flex;gap:6px;align-items:center;cursor:pointer;color:inherit}.mt-cols-row button{border:1px solid #e5e7eb;background:#fff;'
        . 'color:#1f2328;border-radius:4px;width:26px;height:24px;cursor:pointer;padding:0}.mt-cols-row button:disabled{opacity:.3;cursor:default}'
        . '.mt-cols-tag{font-size:10px;background:#eef2ff;color:#3730a3;border-radius:3px;padding:0 4px}.mt-cols-btns{display:flex;gap:8px;margin-top:10px;justify-content:flex-end}'
        . '.mt-cols-btns button{border:1px solid #d1d5db;background:#fff;color:#1f2328;border-radius:5px;padding:5px 12px;cursor:pointer}'
        . '.mt-cols-btns .mt-primary{background:#1d4ed8;border-color:#1d4ed8;color:#fff}'
        // the pin before a title, the tags, the sortable heads of the added columns
        // (over the corner of the picture, so the title does not move; an unpinned one only while the row is pointed at)
        . 'td:has(> .mt-pin){position:relative}.mt-pin{position:absolute;left:4px;top:6px;z-index:2;border:0;background:#fff;box-shadow:0 1px 3px rgba(0,0,0,.3);'
        . 'padding:4px;margin:0;cursor:pointer;color:#6b7280;line-height:0;border-radius:50%;opacity:0;transition:opacity .15s}'
        . 'tr:hover .mt-pin,.mt-pin:focus-visible,.mt-pin[aria-pressed="true"]{opacity:1}.mt-pin:hover,.mt-pin:focus-visible{color:#1d4ed8}'
        . '.mt-pin[aria-pressed="true"]{color:#1d4ed8}'
        . 'tr:has(.mt-pin[aria-pressed="true"]) > td{background-color:#f5f8ff}'
        . '.mt-tag{display:inline-block;font-size:11px;line-height:16px;padding:1px 7px;margin:1px 2px 1px 0;border-radius:10px;background:#eef2f7;color:#334155;white-space:nowrap}'
        . 'th.mt-sortable{cursor:pointer;user-select:none;white-space:nowrap}th.mt-sortable:hover{color:#1d4ed8}.mt-sort-mark{margin-left:4px;font-size:10px;opacity:.35}'
        . 'th.mt-sorted .mt-sort-mark{opacity:1;color:#1d4ed8}th.mt-sortable:hover .mt-sort-mark{opacity:.8}';

    public const LIST_CSS ='.mt-list-tools{display:flex;align-items:center;gap:12px;margin:0 0 8px}.mt-cols-btn{border:1px solid #d1d5db;background:#fff;color:#1f2328;border-radius:6px;'
        . 'padding:6px 12px;cursor:pointer;font-size:13px}.mt-cols-btn:hover{border-color:#1d4ed8;color:#1d4ed8}.mt-list-hint{font-size:12px;color:#6b7280}'
        . '[data-mt-edit]{cursor:pointer;position:relative}[data-mt-edit]:hover{outline:1px dashed #93c5fd;outline-offset:-3px}[data-mt-edit].mt-saving{opacity:.5}'
        . '[data-mt-edit].mt-saved{background:#dcfce7!important;transition:background 1.5s}[data-mt-edit] input{width:100%;min-width:80px;box-sizing:border-box;'
        . 'padding:3px 6px;font:inherit;border:1px solid #1d4ed8;border-radius:4px}[data-mt-variants]::after{content:"ⓘ";font-size:11px;color:#b45309;margin-left:4px}'
        . '[data-mt-badges]{cursor:pointer;min-width:60px}[data-mt-badges]:hover{outline:1px dashed #93c5fd;outline-offset:-3px}'
        . '.mt-badge{display:inline-block;color:#fff;font-size:11px;font-weight:600;padding:1px 7px;border-radius:10px;margin:1px 2px 1px 0;white-space:nowrap}'
        . '.mt-col{font-size:13px}.mt-col small{color:#6b7280}.mt-author{display:inline-block;vertical-align:middle;margin-left:4px;font-size:13px}'
        . '.mt-author:first-child{margin-left:0}.mt-author-guess{color:#9ca3af;font-style:italic}';

    public const GHOST_CSS = 'tbody.mt-ghosts tr.mt-ghost td{color:#9ca3af!important;background:#fafafa}tbody.mt-ghosts tr.mt-ghost .post-intro-image{filter:grayscale(1);opacity:.45}'
        . 'tbody.mt-ghosts tr.mt-ghost .mt-badge{opacity:.5}.mt-ghost-title{display:flex;align-items:center;line-height:18px;font-style:italic}'
        . '.mt-ghost-title .post-intro-image{display:block;flex:0 0 50px;width:50px;height:50px;margin-right:15px;background-size:cover;background-position:center;border-radius:3px}'
        . '.mt-ghost-note{margin:4px 0 0 65px;font-size:12px;line-height:16px;color:#6b7280}'
        . '.mt-ghost-note a{display:inline!important;color:#1d4ed8!important;text-decoration:underline}.mt-ghost-mark{font-size:15px;color:#9ca3af}'
        . 'tbody.mt-ghosts tr.mt-ghost-head td{background:#f3f4f6;color:#4b5563;font-size:12px;font-weight:600;padding:8px 14px;text-align:left!important;border-top:2px dashed #d1d5db}';

    /**
     * The Joomla user who made each page, for the column "Author" (Gridbox shows there only its own
     * authors, which most pages have none of): the user who sent the page from the site (Gridbox's
     * user_id), else the history of MerTools — its entry "created"/"duplicated", or for a page older
     * than the history its first change, marked as a guess.
     *
     * @param array<int, array<string, mixed>> $pages  id => row with user_id
     *
     * @return array<int, array{name: string, tip: string, known: bool}>
     */
    private function creators(array $pages): array
    {
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        try {
            $history = (new History($db))->creators(array_keys($pages));
        } catch (\Throwable $e) {
            $history = [];
        }
        $userIds = array_unique(array_filter(array_map('intval', array_merge(array_column($pages, 'user_id'), array_column($history, 'user_id')))));
        $names   = $userIds ? ($db->setQuery('SELECT id, name FROM ' . $db->quoteName('#__users') . ' WHERE id IN (' . implode(',', $userIds) . ')')
            ->loadAssocList('id', 'name') ?: []) : [];
        $out = [];
        foreach ($pages as $id => $page) {
            $userId = (int) ($page['user_id'] ?? 0);
            if ($userId > 0 && isset($names[$userId])) {
                $out[$id] = ['name' => (string) $names[$userId], 'tip' => Text::sprintf('PLG_SYSTEM_MERTOOLS_LIST_AUTHOR_SUBMITTED', $names[$userId]), 'known' => true];
                continue;
            }
            if (!isset($history[$id])) {
                continue;
            }
            $entry = $history[$id];
            // the name the user has now; a deleted user by the name kept in the history ("Name (username)")
            $name = (string) ($names[$entry['user_id']] ?? preg_replace('/\s*\([^()]*\)$/', '', $entry['user_name']));
            if ($name === '') {
                continue;
            }
            $when     = HTMLHelper::_('date', $entry['created'], Text::_('DATE_FORMAT_LC4'));
            $out[$id] = ['name' => $name, 'tip' => Text::sprintf($entry['known'] ? 'PLG_SYSTEM_MERTOOLS_LIST_AUTHOR_MADE' : 'PLG_SYSTEM_MERTOOLS_LIST_AUTHOR_GUESS', $name, $when),
                'known' => $entry['known']];
        }

        return $out;
    }

    /**
     * The items of other folders added to this one (Gridbox keeps the extra folders of an item in
     * #__gridbox_category_page_map, the main one in page_category), with the list's filters applied.
     *
     * @return array<int, array<string, mixed>>  id => item
     */
    private function ghostItems(int $appId, string $appType, int $category): array
    {
        $db      = Factory::getContainer()->get(DatabaseInterface::class);
        $app     = $this->plugin->app();
        $context = 'com_gridbox.' . (GridboxStamp::three() ? 'app.' : 'apps.') . strtolower($appType);
        $query   = 'SELECT DISTINCT p.id, p.title, p.published, p.intro_image, p.page_category, p.hits, p.created, p.language, c.title AS main_title'
            . ' FROM ' . $db->quoteName('#__gridbox_category_page_map') . ' AS m JOIN ' . $db->quoteName('#__gridbox_pages') . ' AS p ON p.id = m.page_id'
            . ' LEFT JOIN ' . $db->quoteName('#__gridbox_categories') . ' AS c ON c.id = p.page_category'
            . ' WHERE m.category_id = ' . $category . ' AND p.app_id = ' . $appId . ' AND p.page_category <> ' . $db->quote('trashed')
            . ' AND p.page_category <> ' . $db->quote((string) $category);
        // the filters of the list (as Gridbox applies them to its own rows)
        $search = trim((string) $app->getUserState($context . '.filter.search', ''));
        if ($search !== '') {
            $query .= ' AND p.title LIKE ' . $db->quote('%' . $db->escape($search, true) . '%', false);
        }
        $state = (string) $app->getUserState($context . '.filter.state', '');
        $query .= is_numeric($state) ? ' AND p.published = ' . (int) $state : ' AND p.published IN (0, 1)';
        if ((int) $app->getUserState($context . '.filter.theme', 0)) {
            $query .= ' AND p.theme = ' . (int) $app->getUserState($context . '.filter.theme', 0);
        }
        if ((int) $app->getUserState($context . '.filter.author', 0)) {
            $query .= ' AND EXISTS (SELECT 1 FROM ' . $db->quoteName('#__gridbox_authors_map') . ' AS a WHERE a.page_id = p.id AND a.author_id = '
                . (int) $app->getUserState($context . '.filter.author', 0) . ')';
        }
        foreach (['access' => 'page_access', 'language' => 'language'] as $filter => $column) {
            $value = (string) $app->getUserState($context . '.filter.' . $filter, '');
            if ($value !== '') {
                $query .= ' AND p.' . $column . ' = ' . $db->quote($value);
            }
        }
        $items = [];
        foreach ($db->setQuery($query . ' ORDER BY c.title, p.title LIMIT 500')->loadAssocList() ?: [] as $row) {
            $items[(int) $row['id']] = $row;
        }

        return $items;
    }

    /** A cell of a ghost row, for a column of Gridbox's list: shown only, nothing to click but the main folder. */
    private function ghostCell(string $key, array $item, array $product, int $appId, array $currency): string
    {
        $esc = static fn ($s) => htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        switch ($key) {
            case 'select':
                // no tick box: Gridbox's bulk actions and its row menu are for the items of this folder
                return '<td class="select-td" data-mt-ghost="' . (int) $item['id'] . '"><span class="mt-ghost-mark" aria-hidden="true">↪</span></td>';
            case 'published':
                $on = (int) $item['published'] === 1;

                return '<td class="status-td"><i class="zmdi zmdi-' . ($on ? 'eye' : 'eye-off') . ' ba-icon-md" title="' . $esc(Text::_($on ? 'JPUBLISHED' : 'JUNPUBLISHED')) . '"></i></td>';
            case 'title':
                $image = trim((string) $item['intro_image']);
                if ($image !== '' && !preg_match('#^(https?:)?//#i', $image)) {
                    $image = Uri::root() . ltrim($image, '/');
                }
                $folder = '<a href="' . $esc('index.php?option=com_gridbox&view=' . (GridboxStamp::three() ? 'app' : 'apps') . '&id=' . $appId . '&category=' . (int) $item['page_category']) . '">'
                    . $esc((string) ($item['main_title'] ?? '') !== '' ? $item['main_title'] : '#' . $item['page_category']) . '</a>';

                return '<td class="title-cell" title="' . $esc(Text::_('PLG_SYSTEM_MERTOOLS_LIST_GHOST_TIP')) . '"><span class="mt-ghost-title">'
                    . ($image !== '' ? '<span class="post-intro-image" style="background-image: url(' . $esc($image) . ');"></span>' : '')
                    . $esc($item['title']) . '</span><div class="mt-ghost-note"' . ($image === '' ? ' style="margin-left:0"' : '') . '>' . Text::sprintf('PLG_SYSTEM_MERTOOLS_LIST_GHOST_NOTE', $folder) . '</div></td>';
            case 'price':
                return '<td class="price-cell">' . $esc(isset($product['price']) ? ListColumns::money((string) $product['price'], $currency) : '') . '</td>';
            case 'stock':
            case 'sku':
                return '<td class="' . $key . '-cell">' . $esc($product[$key] ?? '') . '</td>';
            case 'page_category':
                return '<td class="category-cell">' . $esc($item['main_title'] ?? '') . '</td>';
            case 'hits':
                return '<td class="hits-cell">' . (int) $item['hits'] . '</td>';
            case 'created':
                return '<td>' . $esc(str_starts_with((string) $item['created'], '0000') ? '' : HTMLHelper::_('date', (string) $item['created'], Text::_('DATE_FORMAT_LC4'), false)) . '</td>';
            case 'language':
                return '<td>' . $esc($item['language'] === '*' ? Text::_('JALL') : $item['language']) . '</td>';
            case 'id':
                return '<td>' . (int) $item['id'] . '</td>';
        }

        return '<td></td>';
    }

    /** The value of a Gridbox field as text: the title of a chosen option, the label of a link, a short text. */
    private static function fieldText(array $field, string $value): string
    {
        if ($value === '') {
            return '';
        }
        $type    = (string) ($field['field_type'] ?? '');
        $options = [];
        $json    = json_decode((string) ($field['options'] ?? ''), true);
        foreach ((array) ($json['items'] ?? []) as $item) {
            if (\is_array($item) && isset($item['key'])) {
                $options[(string) $item['key']] = (string) ($item['title'] ?? $item['key']);
            }
        }
        if (\in_array($type, ['select', 'radio'], true)) {
            return $options[$value] ?? $value;
        }
        if ($type === 'checkbox') {
            $keys = json_decode($value, true);

            return implode(', ', array_map(static fn ($k) => $options[(string) $k] ?? (string) $k, \is_array($keys) ? $keys : [$value]));
        }
        if ($type === 'url') {
            $link = json_decode($value, true);

            return \is_array($link) ? (string) ($link['label'] ?? $link['link'] ?? '') : $value;
        }
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        return mb_strlen($text) > 80 ? mb_substr($text, 0, 79) . '…' : $text;
    }

    /** Fields hidden from the columns window by default (a link to a manual is no column for a list). */
    public const LIST_FIELDS_HIDDEN = '';

    /** @return array<string, true> the hidden fields of the setting: names (lower case, without a final ":") and ids */
    private static function hiddenFields(string $setting): array
    {
        $out = [];
        foreach (preg_split('/\R|,/', $setting) ?: [] as $line) {
            $line = mb_strtolower(rtrim(trim($line), ':'));
            if ($line !== '') {
                $out[$line] = true;
            }
        }

        return $out;
    }

    /** A field offered as a column: it has a real name (letters or digits) and is not hidden by name or id. */
    private static function fieldOffered(array $field, array $hidden): bool
    {
        $label = trim((string) ($field['label'] ?? ''));
        if (!preg_match('/[\p{L}\p{N}]/u', $label)) {
            return false;
        }

        return !isset($hidden[mb_strtolower(rtrim($label, ':'))]) && !isset($hidden[(string) (int) ($field['id'] ?? 0)]);
    }

    /** The product has versions or sets (Gridbox options with their own prices). */
    private static function hasVariants(string $variations): bool
    {
        $data = json_decode($variations, true);

        return \is_array($data) && $data !== [];
    }

    /** The name of a badge: its title; the discount badge of Gridbox ("sale", no title) as "Discount −%". */
    private static function badgeLabel(array $badge): string
    {
        $title = trim((string) ($badge['title'] ?? ''));

        return ($badge['type'] ?? '') === 'sale' && $title === '' ? Text::_('PLG_SYSTEM_MERTOOLS_LIST_BADGE_SALE') : ($title !== '' ? $title : '#' . (int) $badge['id']);
    }

    /** The badges of a product as Gridbox shows them (the discount with its percentage). */
    private static function badgesHtml(array $ids, array $all, array $product): string
    {
        $out = [];
        foreach ($ids as $id) {
            $badge = $all[$id] ?? null;
            if (!$badge) {
                continue;
            }
            $label = self::badgeLabel($badge);
            if (($badge['type'] ?? '') === 'sale' && trim((string) $badge['title']) === '' && isset($product['price'])) {
                $price = (float) $product['price'];
                $sale  = (string) $product['sale_price'] === '' ? $price : (float) $product['sale_price'];
                $label = '- ' . ($price == 0.0 ? 0 : (int) round(100 - $sale * 100 / $price)) . '%';
            }
            $color = preg_match('/^#[0-9a-f]{3,8}$/i', (string) $badge['color']) ? (string) $badge['color'] : '#6b7280';
            $out[] = '<span class="mt-badge" style="background:' . $color . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
        }

        return implode(' ', $out);
    }

    /**
     * The badges of a product chosen in the list: the map of Gridbox replaced (in the chosen order), noted
     * in the edit history. Refused while the product is open in the Gridbox editor (it saves its badges).
     */
    public function listBadges(): array
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $user  = $app->getIdentity();
        $id    = $input->getInt('id', 0);
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $row   = $id > 0 ? $db->setQuery('SELECT d.price, d.sale_price, p.title, p.app_id FROM ' . $db->quoteName('#__gridbox_store_product_data') . ' AS d INNER JOIN '
            . $db->quoteName('#__gridbox_pages') . ' AS p ON p.id = d.product_id WHERE d.product_id = ' . $id . ' ORDER BY d.id LIMIT 1')->loadAssoc() : null;
        if (!$row) {
            return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_NOT_PRODUCT')];
        }
        // the permissions of the product, its category and app, as Gridbox's editor has them
        if (!$this->plugin->locks()->mayEdit($user, '', $id)) {
            return ['success' => false, 'message' => Text::_('JERROR_ALERTNOAUTHOR')];
        }
        if ($this->plugin->locks()->lockOn()) {
            $lock = $this->plugin->locks()->editLocks()->get(EditLock::key('', $id));
            if (EditLock::held($lock, time(), $this->plugin->locks()->lockIdle())) {
                return ['success' => false, 'message' => Text::sprintf('PLG_SYSTEM_MERTOOLS_LIST_UI_LOCKED', preg_replace('/\s*\([^()]*\)$/', '', (string) $lock['user_name']))];
            }
        }
        $all = [];
        foreach ($db->setQuery('SELECT id, title, color, type FROM ' . $db->quoteName('#__gridbox_store_badges'))->loadAssocList() ?: [] as $badge) {
            $all[(int) $badge['id']] = $badge;
        }
        $chosen = json_decode($input->getString('badges', '[]'), true);
        $chosen = array_values(array_unique(array_filter(array_map('intval', \is_array($chosen) ? $chosen : []), static fn ($b) => isset($all[$b]))));
        $old    = array_map('intval', $db->setQuery('SELECT badge_id FROM ' . $db->quoteName('#__gridbox_store_badges_map') . ' WHERE product_id = ' . $id
            . ' ORDER BY order_list, id')->loadColumn() ?: []);
        if ($old !== $chosen) {
            $db->setQuery('DELETE FROM ' . $db->quoteName('#__gridbox_store_badges_map') . ' WHERE product_id = ' . $id)->execute();
            foreach ($chosen as $i => $badgeId) {
                $db->setQuery('INSERT INTO ' . $db->quoteName('#__gridbox_store_badges_map') . ' (product_id, badge_id, order_list) VALUES (' . $id . ', ' . $badgeId . ', ' . $i . ')')->execute();
            }
            $names = fn (array $ids) => implode(', ', array_map(fn ($b) => isset($all[$b]) ? self::badgeLabel($all[$b]) : '#' . $b, $ids));
            if ($this->plugin->history()->historyOn()) {
                try {
                    $history = new History($db);
                    $history->ensureTables();
                    $history->record($id, (int) $row['app_id'], (string) $row['title'], (int) $user->id, MerTools::userLabel($user), 'edited',
                        [['f' => 'badges', 'from' => $names($old), 'to' => $names($chosen)]], 'admin', gmdate('Y-m-d H:i:s'));
                    if ((int) $this->plugin->params->get('history_actionlog', 1) === 1) {
                        $this->plugin->history()->historyActionLog('edited', $id, (string) $row['title'], (int) $user->id, (string) $user->username);
                    }
                } catch (\Throwable $e) {
                }
            }
            $this->plugin->speed()->purgeKeptPages();
        }

        return ['success' => true, 'raw' => implode(',', $chosen), 'html' => self::badgesHtml($chosen, $all, $row)];
    }

    /** The columns window saved: the order of the shown columns (empty = Gridbox's own again). */
    public function listColumnsSave(): array
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $user  = $app->getIdentity();
        $list  = $input->getString('list', '');
        if (!preg_match('/^(apps\.\d{1,9}|pages)$/', $list)) {
            return ['success' => false, 'message' => 'list'];
        }
        $clean = static fn ($v) => array_values(array_filter(array_map('strval', \is_array($v) ? $v : []), static fn ($k) => preg_match('/^[a-z_0-9]{1,40}$/', $k)));
        $order = $clean(json_decode($input->getString('order', '[]'), true));
        $known = $clean(json_decode($input->getString('known', '[]'), true));
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $key   = $db->quote($this->listProfileKey($list));
        $db->setQuery('DELETE FROM ' . $db->quoteName('#__user_profiles') . ' WHERE user_id = ' . (int) $user->id . ' AND profile_key = ' . $key)->execute();
        if ($order) {
            $db->setQuery('INSERT INTO ' . $db->quoteName('#__user_profiles') . ' (user_id, profile_key, profile_value, ordering) VALUES (' . (int) $user->id . ', ' . $key
                . ', ' . $db->quote(json_encode(['order' => \array_slice($order, 0, 60), 'known' => \array_slice($known, 0, 60)])) . ', 0)')->execute();
        }

        return ['success' => true];
    }

    /**
     * A price, sale price, stock or SKU changed in the list: checked, kept as Gridbox keeps it, noted in
     * the edit history, kept pages emptied. Refused while the product is open in the Gridbox editor
     * (its next save would put the old value back).
     */
    public function listEdit(): array
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $user  = $app->getIdentity();
        $id    = $input->getInt('id', 0);
        $field = $input->getCmd('field', '');
        if ($id <= 0 || !isset(ListColumns::EDITABLE[$field])) {
            return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_ERROR')];
        }
        $typed    = (string) $input->post->get('value', '', 'raw');
        $decimals = max(0, min(4, (int) ($this->plugin->storeCurrency()['decimals'] ?? 2)));
        $percent  = $field === 'sale_price' ? ListColumns::percent($typed) : null;
        $value    = $percent === null ? ListColumns::clean(ListColumns::EDITABLE[$field], $typed, $decimals) : '';
        if ($value === null || ($field === 'price' && $value === '')) {
            return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_BAD_' . strtoupper(ListColumns::EDITABLE[$field]))];
        }
        $db  = Factory::getContainer()->get(DatabaseInterface::class);
        $row = $db->setQuery('SELECT d.id, d.' . $db->quoteName($field) . ' AS value, d.price AS base_price, p.title, p.app_id FROM ' . $db->quoteName('#__gridbox_store_product_data')
            . ' AS d INNER JOIN ' . $db->quoteName('#__gridbox_pages') . ' AS p ON p.id = d.product_id WHERE d.product_id = ' . $id . ' ORDER BY d.id LIMIT 1')->loadAssoc();
        if (!$row) {
            return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_NOT_PRODUCT')];
        }
        // the permissions of the product, its category and app, as Gridbox's editor has them
        if (!$this->plugin->locks()->mayEdit($user, '', $id)) {
            return ['success' => false, 'message' => Text::_('JERROR_ALERTNOAUTHOR')];
        }
        if ($this->plugin->locks()->lockOn()) {
            $lock = $this->plugin->locks()->editLocks()->get(EditLock::key('', $id));
            if (EditLock::held($lock, time(), $this->plugin->locks()->lockIdle())) {
                return ['success' => false, 'message' => Text::sprintf('PLG_SYSTEM_MERTOOLS_LIST_UI_LOCKED', preg_replace('/\s*\([^()]*\)$/', '', (string) $lock['user_name']))];
            }
        }
        // "10%" in the sale price: the regular price minus 10 % (0 % = no sale price)
        if ($percent !== null) {
            $value = $percent > 0 && (float) $row['base_price'] > 0
                ? ListColumns::clean('money', number_format((float) $row['base_price'] * (1 - $percent / 100), $decimals, '.', ''), $decimals)
                : '';
            // a price the list could not keep: refused, the sale price stays as it is
            if ($value === null) {
                return ['success' => false, 'message' => Text::_('PLG_SYSTEM_MERTOOLS_LIST_UI_BAD_MONEY')];
            }
        }
        $old = (string) $row['value'];
        if ($old !== $value) {
            $db->setQuery('UPDATE ' . $db->quoteName('#__gridbox_store_product_data') . ' SET ' . $db->quoteName($field) . ' = ' . $db->quote($value)
                . ' WHERE id = ' . (int) $row['id'])->execute();
            // the price history of Omnibus: told now, not at its next hourly check (a price lowered and raised
            // again within the hour would be missed), and before the kept pages go
            if (($field === 'price' || $field === 'sale_price') && Omnibus::enabled($this->plugin->params)) {
                try {
                    Shop::omnibusNext(Shop::newOmnibusStore()->sync());
                } catch (\Throwable $e) {
                }
            }
            if ($this->plugin->history()->historyOn()) {
                try {
                    $history = new History($db);
                    $history->ensureTables();
                    $history->record($id, (int) $row['app_id'], (string) $row['title'], (int) $user->id, MerTools::userLabel($user), 'edited',
                        [['f' => 'product_' . $field, 'from' => $old, 'to' => $value]], 'admin', gmdate('Y-m-d H:i:s'));
                    if ((int) $this->plugin->params->get('history_actionlog', 1) === 1) {
                        $this->plugin->history()->historyActionLog('edited', $id, (string) $row['title'], (int) $user->id, (string) $user->username);
                    }
                } catch (\Throwable $e) {
                }
            }
            $this->plugin->speed()->purgeKeptPages();
        }
        $kind = ListColumns::EDITABLE[$field];

        return ['success' => true, 'raw' => $value, 'display' => $kind === 'money' ? ListColumns::money($value, $this->plugin->storeCurrency()) : $value];
    }
}
