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
        $this->checkToken();
        Settings::loadLanguage();
        $this->setRedirect(Route::_('index.php?option=com_mertools', false));
        $user = $this->app->getIdentity();
        $id   = $this->input->post->getInt('id', 0);
        // whoever may edit Gridbox's pages (and sees the control panel)
        if (!$user || !$user->authorise('core.edit', 'com_gridbox') || !$user->authorise('core.manage', 'com_plugins')) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }
        // the page itself: Gridbox's own rule for its editor (Edit on the page, or Edit Own for one of its authors)
        $plugin = $this->app->bootPlugin('mertools', 'system');
        if (!method_exists($plugin, 'locks') || !$plugin->locks()->mayEdit($user, '', $id)) {
            $this->setMessage(Text::_('JERROR_ALERTNOAUTHOR'), 'error');

            return;
        }
        if (!class_exists(GridboxStamp::class) || !GridboxStamp::three()) {
            $this->setMessage(Text::_('COM_MERTOOLS_SLIDERS_NO_GRIDBOX3'), 'error');

            return;
        }
        $idle = max(0, (int) Settings::params()->get('lock_idle', 30)) * 60;
        try {
            $out = ContentSliders::convertPage($id, $idle);
        } catch (\Throwable $e) {
            $this->setMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_ERROR', $e->getMessage()), 'error');

            return;
        }
        if (\is_string($out)) {
            $this->setMessage(Text::_($out), 'error');

            return;
        }
        $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_DONE', \count($out['done']), $out['version']));
        $lost = array_unique(array_merge(...array_values($out['lost'])));
        if ($lost) {
            $this->app->enqueueMessage(Text::_('COM_MERTOOLS_SLIDERS_LOST') . ' '
                . rtrim(implode(' ', array_map(fn ($code) => Text::_('COM_MERTOOLS_SLIDERS_LOST_' . $code), $lost)), ';') . '.', 'warning');
        }
        if ($out['failed']) {
            $this->app->enqueueMessage(Text::sprintf('COM_MERTOOLS_SLIDERS_FAILED', \count($out['failed'])), 'warning');
        }
    }
}
