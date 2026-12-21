<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Importing a Markdown document into the Gridbox editor of a blog post: a button next to the
 * "Advanced Editor" switch (media/js/mertools-mdimport.js). The script finds out in the editor whether
 * the page is a post; here it is only put on the editor of a logged-in user.
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Extension\MerTools;
use Merserwis\Plugin\System\MerTools\Tool\LayoutImages;

final class EditorImport extends Feature
{
    /** the title of the library's row a layout passes through on its way into the editor (taken out after) */
    private const LAYOUT_ROW = 'MerTools import ';

    public function enabled(): bool
    {
        return (bool) (int) $this->plugin->params->get('blog_md_import', 1);
    }

    public function importScript(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        if (!$this->enabled() || $input->getCmd('option') !== 'com_gridbox' || $input->getCmd('view') !== 'editor') {
            return;
        }
        $user = $app->getIdentity();
        if (!$user || $user->guest) {
            return;
        }
        $this->plugin->loadLanguage();
        $this->plugin->editorScript('mdimport', [
            'placeholders' => $this->placeholders(),
            'layout'       => ['url' => Uri::root(true) . '/index.php', 'token' => Session::getFormToken(), 'root' => Uri::root(true) . '/'],
            'texts'        => [
                'button'  => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_BUTTON'),
                'side'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_SIDE'),
                'working' => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_WORKING'),
                'done'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_DONE'),
                'rest'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_REST'),
                'overwrite' => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_OVERWRITE'),
                'failed'  => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_FAILED'),
                'filled'  => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_FILLED'),
                'kept'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_KEPT'),
                'restoreBar' => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_RESTORE_BAR'),
                'restore'  => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_RESTORE'),
                'restored' => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_RESTORED'),
                'changed'  => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_CHANGED'),
                'close'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_CLOSE'),
                'export'   => Text::_('PLG_SYSTEM_MERTOOLS_MDEXPORT_BUTTON'),
                'layoutExport' => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_EXPORT'),
                'layoutImport' => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_IMPORT'),
                'layoutSaved'  => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_SAVED'),
                'layoutDone'   => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_DONE'),
                'layoutBad'    => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_BAD'),
                'layoutImages' => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_IMAGES'),
                'layoutEmpty'  => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_EMPTY'),
                'layoutActive' => Text::_('PLG_SYSTEM_MERTOOLS_LAYOUT_ACTIVE'),
                'exported' => Text::_('PLG_SYSTEM_MERTOOLS_MDEXPORT_DONE'),
                'skipped'  => Text::_('PLG_SYSTEM_MERTOOLS_MDEXPORT_SKIPPED'),
                'names'   => [
                    'title'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_NAME_TITLE'),
                    'alias'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_NAME_ALIAS'),
                    'intro'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_NAME_INTRO'),
                    'keywords' => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_NAME_KEYWORDS'),
                ],
                'empty'   => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_EMPTY'),
                'large'   => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_LARGE'),
                'fail'    => Text::_('PLG_SYSTEM_MERTOOLS_MDIMPORT_FAIL'),
            ],
        ]);
    }

    /**
     * The list of an app's items with Gridbox's CSV import (a store's products): many Markdown documents at once,
     * made into one CSV file of Gridbox's own kind in its dialog (media/js/mertools-mdcsv.js with the parser of
     * mertools-mdimport.js); Gridbox's import creates the products. The categories of the app for the choice of one.
     */
    /**
     * The requests of the editor's import of a layout (POST ?mertools_layout=…, with the form token): image (a picture
     * of the layout written under images/, its path on this site answered), section (the layout as a row of Gridbox's
     * library, which the editor then puts in the page as it puts any block of the library: new ids, its modules
     * started) and drop (that row taken out again).
     */
    public function layoutEndpoint(): void
    {
        $app    = $this->plugin->app();
        $input  = $app->getInput();
        $action = $input->getCmd('mertools_layout', '');
        if ($action === '') {
            return;
        }
        $user = $app->getIdentity();
        // whoever the editor of that page admits (Edit, Edit Own, Edit Layouts), as EditLocks::mayEdit judges it
        $may  = $user && !$user->guest && ($user->authorise('core.edit', 'com_gridbox')
            || $this->plugin->locks()->mayEdit($user, $input->post->getCmd('edit_type', ''), $input->post->getInt('id', 0)));
        if (!$this->enabled() || !$may || !Session::checkToken('request')
            || strtoupper((string) $input->getMethod()) !== 'POST' || !\in_array($action, ['image', 'section', 'drop'], true)) {
            $this->plugin->sendJson(['ok' => false], 403);
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        if ($action === 'image') {
            $bytes = base64_decode((string) $input->post->get('data', '', 'raw'), true);
            $path  = $bytes === false ? null : LayoutImages::save(JPATH_ROOT, (string) $input->post->get('path', '', 'raw'), $bytes);
            $this->plugin->sendJson(['ok' => $path !== null, 'path' => $path]);
        }
        if ($action === 'drop') {
            // the row this import made: its id and its title, which holds a random part only that answer gave
            $title = (string) $input->post->get('title', '', 'raw');
            if (str_starts_with($title, self::LAYOUT_ROW)) {
                $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__gridbox_library'))
                    ->where($db->quoteName('id') . ' = ' . $input->post->getInt('row', 0))->where($db->quoteName('title') . ' = ' . $db->quote($title)))->execute();
            }
            $this->plugin->sendJson(['ok' => true]);
        }
        $html  = (string) $input->post->get('html', '', 'raw');
        $items = json_decode((string) $input->post->get('items', '', 'raw'));
        if ($html === '' || !\is_object($items)) {
            $this->plugin->sendJson(['ok' => false], 400);
        }
        // rows of imports that never came to their end (a tab closed): taken out after an hour ("MerTools import <time> <random>")
        $stale = $db->setQuery($db->getQuery(true)->select($db->quoteName(['id', 'title']))->from($db->quoteName('#__gridbox_library'))
            ->where($db->quoteName('title') . ' LIKE ' . $db->quote(self::LAYOUT_ROW . '%')))->loadAssocList();
        foreach ($stale as $old) {
            if (preg_match('/^' . preg_quote(self::LAYOUT_ROW, '/') . '(\d+) [0-9a-f]{16}$/', $old['title'], $m) && (int) $m[1] < time() - 3600) {
                $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__gridbox_library'))->where($db->quoteName('id') . ' = ' . (int) $old['id']))->execute();
            }
        }
        $row = (object) ['title' => self::LAYOUT_ROW . time() . ' ' . bin2hex(random_bytes(8)), 'image' => '', 'type' => 'section', 'global_item' => '',
            'item' => json_encode(['html' => $html, 'items' => $items], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
        $db->insertObject('#__gridbox_library', $row, 'id');
        $this->plugin->sendJson(['ok' => true, 'id' => (int) $row->id, 'title' => $row->title]);
    }

    public function csvScript(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $id    = $input->getInt('id', 0);
        if (!$this->enabled() || $input->getCmd('option') !== 'com_gridbox' || !\in_array($input->getCmd('view'), ['apps', 'app'], true) || $id <= 0
            || $input->getCmd('format', 'html') !== 'html') {
            return;
        }
        $body = (string) $app->getBody();
        $user = $app->getIdentity();
        // the import of a CSV: Gridbox 2's options, Gridbox 3's window (the list of an app only: the orders have one too)
        if (!$user || $user->guest || (!str_contains($body, 'data-key="csv-import-options"') && !str_contains($body, 'id="import-csv-modal"'))) {
            return;
        }
        $this->plugin->loadLanguage();
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $cats  = $db->setQuery($db->getQuery(true)->select($db->quoteName('title'))->from($db->quoteName('#__gridbox_categories'))
            ->where($db->quoteName('app_id') . ' = ' . $id)->order($db->quoteName('title')))->loadColumn();
        $texts = [];
        foreach (['CHOOSE', 'FILES', 'CHOSEN', 'NO_CATEGORY', 'REST_NONE', 'REST_INTO', 'PUBLISHED', 'FILLED', 'NOTHING', 'FAILED', 'LEFT', 'LARGE', 'FAIL'] as $k) {
            $texts[lcfirst(str_replace(' ', '', ucwords(strtolower(str_replace('_', ' ', $k)))))] = Text::_('PLG_SYSTEM_MERTOOLS_MDCSV_' . $k);
        }
        $cfg  = ['texts' => $texts, 'categories' => array_values(array_unique(array_map('strval', $cats)))];
        $src  = fn (string $name) => '<script src="' . Uri::root(true) . '/media/plg_system_mertools/js/mertools-' . $name . (JDEBUG ? '' : '.min') . '.js?' . MerTools::VERSION . '" defer></script>';
        $tail = '<script type="application/json" id="mertools-mdcsv-config">' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) . '</script>'
            . $src('mdimport') . $src('mdcsv');
        $pos  = strripos($body, '</body>');
        $app->setBody($pos === false ? $body . $tail : substr($body, 0, $pos) . $tail . substr($body, $pos));
    }

    /**
     * Gridbox's text of the empty first module of a new post ("Click Here And Start Typing" in English),
     * in the language of the editor, the site's default one and English: the post may have been made in any.
     */
    private function placeholders(): array
    {
        $current = $this->plugin->app()->getLanguage();
        $tags    = [$current->getTag(), (string) ComponentHelper::getParams('com_languages')->get('site', 'en-GB'), 'en-GB'];
        $texts   = [];
        foreach (array_unique($tags) as $tag) {
            try {
                $lang = $tag === $current->getTag() ? $current : Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($tag);
                $lang->load('com_gridbox', JPATH_SITE);
                $text = trim($lang->_('START_TYPING_HERE'));
            } catch (\Throwable $e) {
                continue;
            }
            if ($text !== '' && $text !== 'START_TYPING_HERE') {
                $texts[] = $text;
            }
        }

        return array_values(array_unique($texts));
    }
}
