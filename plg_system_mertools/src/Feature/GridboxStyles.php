<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * The stylesheets Gridbox made before it was updated, made again. Gridbox writes a stylesheet of each page,
 * app, system page and of the theme from their settings when one is missing, and keeps it; Gridbox 3 does
 * not remove those of Gridbox 2 when it is installed, so a page showed with Gridbox 2's rules for Gridbox 3's
 * markup (tabs without their look, icons of another size) until a save in the editor, where Gridbox 3 removes
 * them all (PerformanceHelper::purge()). MerTools does the same once after Gridbox 3 is installed or updated:
 * its own removal of the stylesheets, Gridbox's minified files and Joomla's cache, a new time of the theme in
 * the addresses of the theme's stylesheets (a CDN or a browser keeping the old one by its address), and
 * MerTools' kept pages (they name the old addresses). Gridbox makes each stylesheet again at the first view,
 * with a new time of the page in its address: Gridbox reads the page before it makes the stylesheet, so the
 * view that makes it named the old time (the old stylesheet of a CDN, or of a kept page); MerTools puts the new
 * time in that view's addresses (watch(), version()); also for a blog (app-<id>.css) and a system page.
 *
 * Made before the update: templates/gridbox/css/storage/responsive.css, made again by Gridbox's template on
 * every view when missing and removed by its purge, older than Gridbox's manifest (written by the installer).
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Balbooa\Component\Gridbox\Site\Helper\Performance\PerformanceHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Log\Log;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Tool\GridboxStamp;

final class GridboxStyles extends Feature
{
    public const MARK = '/templates/gridbox/css/storage/responsive.css';

    /** Are Gridbox's stylesheets older than the installed Gridbox (both times known)? */
    public static function stale(int|false $installed, int|false $made): bool
    {
        return $installed !== false && $made !== false && $made < $installed;
    }

    /**
     * The views whose stylesheet Gridbox makes when it is missing, after the view read the time for its address:
     * the input naming the item, its table (saved_time set when the stylesheet is made), the stylesheet's folder,
     * its file and the files of the same address's time.
     */
    private const VIEWS = [
        'page'   => ['id', '#__gridbox_pages', '/components/com_gridbox/assets/css/storage/', 'style-%d', 'style-%d|post-\d+'],
        'blog'   => ['app', '#__gridbox_app', '/components/com_gridbox/assets/css/storage/', 'app-%d', 'app-%d'],
        'system' => ['id', '#__gridbox_system_pages', '/templates/gridbox/css/storage/', 'system-page-%d', 'system-page-%d'],
    ];

    /** The view whose stylesheet Gridbox makes in this request, its item and its time before (watch()). */
    private ?array $made = null;

    /** The time in the addresses of a view's stylesheets made new (one without a time gets the new one). */
    public static function readdress(string $html, string $view, int $id, string $old, string $new): string
    {
        if (!isset(self::VIEWS[$view]) || $old === $new || $new === '') {
            return $html;
        }
        [, , $dir, , $files] = self::VIEWS[$view];
        $address = '#(' . preg_quote($dir, '#') . '(?:' . sprintf($files, $id) . ')\.css)'
            . ($old === '' ? '' : '\?' . preg_quote($old, '#')) . '(?=["\'' . ($old === '' ? '' : '&') . '])#';

        return preg_replace($address, '${1}?' . $new, $html) ?? $html;
    }

    /** After the route: a page, blog or system page of Gridbox 3 viewed whose stylesheet is missing, so made in this view. */
    public function watch(): void
    {
        $input = $this->plugin->app()->getInput();
        $view  = $input->getCmd('view');
        if ($input->getCmd('option') !== 'com_gridbox' || !isset(self::VIEWS[$view])) {
            return;
        }
        [$key, , $dir, $file] = self::VIEWS[$view];
        $id = $input->getInt($key, 0);
        if ($id <= 0 || is_file(JPATH_ROOT . $dir . sprintf($file, $id) . '.css') || !GridboxStamp::three()) {
            return;
        }
        $old = $this->savedTime($view, $id);
        if ($old !== null) {
            $this->made = [$view, $id, $old];
        }
    }

    /** The view's HTML, its stylesheet made: the new time in its addresses. */
    public function version(string $html): string
    {
        if (!$this->made) {
            return $html;
        }
        [$view, $id, $old] = $this->made;
        $new = $this->savedTime($view, $id);

        return $new === null ? $html : self::readdress($html, $view, $id, $old, $new);
    }

    /** The item's saved_time; null when it cannot be read (the page then served as Gridbox made it). */
    private function savedTime(string $view, int $id): ?string
    {
        try {
            $db = Factory::getContainer()->get(DatabaseInterface::class);

            return (string) $db->setQuery($db->getQuery(true)->select($db->quoteName('saved_time'))->from($db->quoteName(self::VIEWS[$view][1]))
                ->where($db->quoteName('id') . ' = ' . $id))->loadResult();
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function refresh(): void
    {
        $stale = fn (): bool => self::stale(@filemtime(JPATH_ADMINISTRATOR . GridboxStamp::MANIFEST), @filemtime(JPATH_ROOT . self::MARK));
        if (strtoupper((string) $this->plugin->app()->getInput()->getMethod()) !== 'GET' || !$stale()
            || !GridboxStamp::three() || !class_exists(PerformanceHelper::class)) {
            return;
        }
        // one request removes them: another one's removal would take the stylesheets this one has just made
        try {
            $db   = Factory::getContainer()->get(DatabaseInterface::class);
            $lock = $db->quote(substr('mertools_styles_' . md5(JPATH_ROOT . '|' . $db->getPrefix()), 0, 64));
            if ((int) $db->setQuery('SELECT GET_LOCK(' . $lock . ', 0)')->loadResult() !== 1) {
                return;
            }
        } catch (\Throwable $e) {
            return;
        }
        try {
            clearstatcache();
            if (!$stale()) {
                return;
            }
            PerformanceHelper::purge();
            $styles = $db->setQuery($db->getQuery(true)->select($db->quoteName(['id', 'params']))->from($db->quoteName('#__template_styles'))
                ->where($db->quoteName('template') . ' = ' . $db->quote('gridbox'))->where($db->quoteName('client_id') . ' = 0'))->loadRowList();
            foreach ($styles as [$id, $params]) {
                $theme = json_decode((string) $params);
                if (!\is_object($theme)) {
                    continue;
                }
                // what Gridbox's save of the theme writes (GridboxHelper::saveTheme)
                $theme->time = date('Y-m-d-H-i-s');
                $row         = (object) ['id' => (int) $id, 'params' => json_encode($theme)];
                $db->updateObject('#__template_styles', $row, 'id');
            }
            $this->plugin->speed()->purgeKeptPages();
            $this->log(Log::INFO, 'Gridbox ' . (GridboxStamp::installed(JPATH_ADMINISTRATOR)['version'] ?? '') . ' installed: the stylesheets made by the Gridbox before it removed, to be made again');
        } catch (\Throwable $e) {
            // not tried again on every request: the mark made new while it is there; removed, Gridbox's template
            // makes it again (it looks only whether the file is there, so an empty one would stay)
            clearstatcache();
            if (is_file(JPATH_ROOT . self::MARK)) {
                @touch(JPATH_ROOT . self::MARK);
            }
            $this->log(Log::WARNING, 'Gridbox\'s stylesheets of before its update not all removed: ' . $e->getMessage());
        } finally {
            try {
                $db->setQuery('SELECT RELEASE_LOCK(' . $lock . ')')->loadResult();
            } catch (\Throwable $e) {
            }
        }
    }

    private function log(int $priority, string $message): void
    {
        try {
            Log::addLogger(['text_file' => 'plg_system_mertools.php'], Log::ALL, ['mertools']);
            Log::add($message, $priority, 'mertools');
        } catch (\Throwable $ignored) {
        }
    }
}
