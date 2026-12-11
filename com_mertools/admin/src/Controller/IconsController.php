<?php

/**
 * @package     Merserwis.Component
 * @subpackage  com_mertools
 *
 * A page's icons of Gridbox 2's fonts turned into SVG (ContentIcons::convertPage), or every page's at once, from
 * the list of the control panel; the same rights and checks as for the Content Sliders (SlidersController). Named
 * "update": a POST whose task says so empties MerTools' kept pages (PageCache::changes).
 */

namespace Merserwis\Component\MerTools\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Merserwis\Component\MerTools\Administrator\Helper\ContentIcons;
use Merserwis\Component\MerTools\Administrator\Helper\Settings;
use Merserwis\Plugin\System\MerTools\Tool\GridboxStamp;

class IconsController extends DisplayController
{
    public function update(): void
    {
        $this->convert([$this->input->post->getInt('id', 0)]);
    }

    /** every page's icons; a page refused or failed stays on the list, its own button tells why */
    public function updateAll(): void
    {
        $this->convert(null);
    }

    private function convert(?array $ids): void
    {
        $this->checkToken();
        Settings::loadLanguage();
        $this->setRedirect(Route::_('index.php?option=com_mertools', false));
        $user   = $this->app->getIdentity();
        $plugin = $this->app->bootPlugin('mertools', 'system');
        if (!$user || !$user->authorise('core.edit', 'com_gridbox') || !$user->authorise('core.manage', 'com_plugins') || !method_exists($plugin, 'locks')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }
        if (!class_exists(GridboxStamp::class) || !GridboxStamp::three()) {
            $this->setMessage(Text::_('COM_MERTOOLS_SLIDERS_NO_GRIDBOX3'), 'error');

            return;
        }
        $idle    = max(0, (int) Settings::params()->get('lock_idle', 30)) * 60;
        $one     = $ids !== null;
        $pages   = $icons = $skipped = 0;
        $missing = [];
        $version = '';
        foreach ($ids ?? ContentIcons::pageIds() as $id) {
            if (!$plugin->locks()->mayEdit($user, '', $id)) {
                $out = 'JERROR_ALERTNOAUTHOR';
            } else {
                try {
                    $out = ContentIcons::convertPage($id, $idle);
                } catch (\Throwable $e) {
                    $out = Text::sprintf('COM_MERTOOLS_ICONS_ERROR', $e->getMessage());
                }
            }
            if (\is_string($out)) {
                if ($one) {
                    $this->setMessage(Text::_($out), 'error');

                    return;
                }
                // a page found by the search with nothing to turn (no icon of the packs after all) is no page left over
                $skipped += $out === 'COM_MERTOOLS_ICONS_NOTHING' ? 0 : 1;
                continue;
            }
            $pages++;
            $icons  += $out['icons'] + $out['settings'];
            $missing = array_merge($missing, $out['missing']);
            $version = $out['version'];
        }
        if ($one) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_ICONS_DONE', $icons, $version));
        } elseif ($pages) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_ICONS_ALL_DONE', $pages, $icons));
        }
        if ($missing = array_unique($missing)) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_ICONS_MISSING', htmlspecialchars(implode(', ', $missing), ENT_QUOTES, 'UTF-8')), 'warning');
        }
        if ($skipped) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_ICONS_ALL_SKIPPED', $skipped), 'warning');
        }
    }
}
