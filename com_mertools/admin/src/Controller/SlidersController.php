<?php

/**
 * @package     Merserwis.Component
 * @subpackage  com_mertools
 *
 * A page's Content Sliders of Gridbox 2 turned into Gridbox 3's Content Carousels (ContentSliders::convertPage), from
 * the warning of the control panel. Named "update": a POST whose task says so empties MerTools' kept pages
 * (PageCache::changes), so visitors get the page with its carousels at once.
 */

namespace Merserwis\Component\MerTools\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Merserwis\Component\MerTools\Administrator\Helper\ContentSliders;
use Merserwis\Component\MerTools\Administrator\Helper\Settings;
use Merserwis\Plugin\System\MerTools\Tool\GridboxStamp;

class SlidersController extends DisplayController
{
    public function update(): void
    {
        $this->convert([$this->input->post->getInt('id', 0)]);
    }

    /** every page's sliders at once; a page refused or failed is left on the list, its button tells why */
    public function updateAll(): void
    {
        $this->convert(null);
    }

    private function convert(?array $ids): void
    {
        $this->checkToken();
        Settings::loadLanguage();
        $this->setRedirect(Route::_('index.php?option=com_mertools', false));
        $user = $this->app->getIdentity();
        if (!$user || !$user->authorise('core.edit', 'com_gridbox') || !$user->authorise('core.manage', 'com_plugins')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }
        $plugin = $this->app->bootPlugin('mertools', 'system');
        if (!method_exists($plugin, 'locks')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }
        if (!class_exists(GridboxStamp::class) || !GridboxStamp::three()) {
            $this->setMessage(Text::_('COM_MERTOOLS_SLIDERS_NO_GRIDBOX3'), 'error');

            return;
        }
        $idle  = max(0, (int) Settings::params()->get('lock_idle', 30)) * 60;
        $one   = $ids !== null;
        $pages = $sliders = $failed = $skipped = 0;
        $lost  = [];
        $version = '';
        foreach ($ids ?? ContentSliders::pageIds() as $id) {
            if (!$plugin->locks()->mayEdit($user, '', $id)) {
                $out = 'JERROR_ALERTNOAUTHOR';
            } else {
                try {
                    $out = ContentSliders::convertPage($id, $idle);
                } catch (\Throwable $e) {
                    $out = Text::sprintf('COM_MERTOOLS_SLIDERS_ERROR', $e->getMessage());
                }
            }
            if (\is_string($out)) {
                if ($one) {
                    $this->setMessage(Text::_($out), 'error');

                    return;
                }
                $skipped++;
                continue;
            }
            $pages++;
            $sliders += \count($out['done']);
            $failed  += \count($out['failed']);
            $lost     = array_merge($lost, ...array_values($out['lost']));
            $version  = $out['version'];
        }
        if ($one) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_DONE', $sliders, $version));
        } elseif ($pages) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_ALL_DONE', $pages, $sliders));
        }
        if ($lost = array_unique($lost)) {
            $this->app->enqueueMessage(Text::_('COM_MERTOOLS_SLIDERS_LOST') . ' '
                . rtrim(implode(' ', array_map(fn ($code) => Text::_('COM_MERTOOLS_SLIDERS_LOST_' . $code), $lost)), ';') . '.', 'warning');
        }
        if ($failed) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_FAILED', $failed), 'warning');
        }
        if ($skipped) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_ALL_SKIPPED', $skipped), 'warning');
        }
    }
}
