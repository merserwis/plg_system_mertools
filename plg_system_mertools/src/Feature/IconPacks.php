<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Gridbox 2's icon packs under Gridbox 3 (Tool/IconFont): Gridbox 3 shows only SVG icons from its library and no
 * longer ships Font Awesome and Flaticon, so the icons of Gridbox 2 are empty in its editor and, where their fonts
 * are gone from the server, on the site.
 *
 *  - The editor's window of icons (view=icons) gets tabs with the packs, as SVG; an icon picked there is written
 *    into Gridbox 3's library (#__gridbox_custom_user_icons, a row per icon, made at its first pick) and handed
 *    to the editor as one of its own, so every element that takes an icon takes it.
 *  - The site: a page still naming the fonts (Gridbox 3 links their stylesheets when a page uses their classes)
 *    gets MerTools' copy of a stylesheet the server no longer has.
 *  - The editor's page (view=gridbox), where Gridbox 3 links none of them: MerTools' copy of Font Awesome's and
 *    Flaticon's, so the icons not yet turned into SVG (the theme's header and footer, apps' layouts) show there too.
 *
 * A page's icons are turned into SVG from the control panel (com_mertools ContentIcons).
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Extension\MerTools;
use Merserwis\Plugin\System\MerTools\Tool\GridboxStamp;
use Merserwis\Plugin\System\MerTools\Tool\IconFont;

final class IconPacks extends Feature
{
    /** the tabs of the window, in this order; their names are the packs' own */
    private const TABS = ['fas' => 'Font Awesome Solid', 'far' => 'Font Awesome Regular', 'fab' => 'Font Awesome Brands', 'flaticon' => 'Flaticon', 'zmdi' => 'Material'];

    /** the stylesheets of Gridbox 2's fonts, as Gridbox links them, and MerTools' copy of each */
    private const SHEETS = ['fontawesome/fontawesome', 'outline/flaticon', 'material/material'];

    /** Gridbox 3's own icons in its library: their group and path */
    private const GROUP = 'gridbox-svg-icon';

    /** May the user use the editor's window of icons? Gridbox 3's own rule for it. */
    private function allowed(): bool
    {
        $user = $this->plugin->app()->getIdentity();

        return $user && !$user->guest && $user->authorise('core.edit', 'com_gridbox') && class_exists(GridboxStamp::class) && GridboxStamp::three();
    }

    /** The window of icons: its script and the tabs it adds. */
    public function libraryScript(): void
    {
        $input = $this->plugin->app()->getInput();
        if ($input->getCmd('option') !== 'com_gridbox' || $input->getCmd('view') !== 'icons' || !$this->allowed()) {
            return;
        }
        $this->plugin->loadLanguage();
        $this->plugin->editorScript('icons', [
            'url'     => Uri::root(true) . '/index.php',
            'token'   => Session::getFormToken(),
            'version' => MerTools::VERSION,
            'tabs'    => array_merge([['key' => '', 'title' => $this->plugin->translate('PLG_SYSTEM_MERTOOLS_ICONS_OWN')]],
                array_map(fn ($key, $title) => ['key' => $key, 'title' => $title], array_keys(self::TABS), self::TABS)),
            'texts'   => ['error' => $this->plugin->translate('PLG_SYSTEM_MERTOOLS_ICONS_ERROR')],
        ]);
    }

    /** The editor's page under Gridbox 3: the stylesheets of Font Awesome and Flaticon when it names their icons. */
    public function editorFonts(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        if ($input->getCmd('option') !== 'com_gridbox' || $input->getCmd('view') !== 'gridbox' || !class_exists(GridboxStamp::class) || !GridboxStamp::three()) {
            return;
        }
        $body  = (string) $app->getBody();
        $links = '';
        foreach (['fontawesome/fontawesome' => '/\\bfa[srlb]?\\s+fa-[a-z0-9]/', 'outline/flaticon' => '/\\bflaticon-[a-z0-9]/'] as $sheet => $class) {
            if (preg_match($class, $body)) {
                $links .= '<link href="' . Uri::root(true) . '/media/plg_system_mertools/icons/' . $sheet . '.css?' . MerTools::VERSION . '" rel="stylesheet">';
            }
        }
        $pos = stripos($body, '</head>');
        if ($links !== '' && $pos !== false) {
            $app->setBody(substr($body, 0, $pos) . $links . substr($body, $pos));
        }
    }

    /**
     * The requests of the window (?mertools_icons=…, with the form token): pack (GET, the icons of a pack) and
     * use (POST, an icon written into Gridbox's library: its row, made once).
     */
    public function endpoint(): void
    {
        $app    = $this->plugin->app();
        $input  = $app->getInput();
        $action = $input->getCmd('mertools_icons', '');
        if ($action === '') {
            return;
        }
        if (!$this->allowed() || !Session::checkToken('request') || !\in_array($action, ['pack', 'use'], true)
            || ($action === 'use') !== (strtoupper((string) $input->getMethod()) === 'POST')) {
            $this->plugin->sendJson(['ok' => false], 403);
        }
        $fonts = new IconFont();
        if ($action === 'pack') {
            $pack = $input->getCmd('pack', '');
            if (!isset(self::TABS[$pack])) {
                $this->plugin->sendJson(['ok' => false], 400);
            }
            // a day in the browser: the packs change only with MerTools (the request names its version)
            $app->setHeader('Cache-Control', 'private, max-age=86400', true);
            $app->setHeader('Content-Type', 'application/json; charset=utf-8', true);
            $app->sendHeaders();
            echo json_encode(['ok' => true, 'icons' => array_map(fn ($icon) => [$icon['name'], $icon['class'], $icon['svg']], $fonts->pack($pack))]);
            $app->close();
        }
        $name = $input->getString('name', '');
        $svg  = null;
        if (preg_match('/^(fas|far|fab)-fa-([a-z0-9-]+)\.svg$|^(flaticon|zmdi)-([a-z0-9-]+)\.svg$/', $name, $m)) {
            $pack = ($m[1] ?? '') !== '' ? $m[1] : $m[3];
            $svg  = $fonts->svg($pack, ($m[2] ?? '') !== '' ? $m[2] : $m[4]);
        }
        if ($svg === null) {
            $this->plugin->sendJson(['ok' => false], 404);
        }
        try {
            $this->plugin->sendJson(['ok' => true, 'id' => $this->libraryRow($name, $svg), 'title' => $name, 'icon' => $svg]);
        } catch (\Throwable $e) {
            $this->plugin->sendJson(['ok' => false, 'message' => $e->getMessage()]);
        }
    }

    /** the id of the icon's row in Gridbox 3's library, the row made when there is none */
    private function libraryRow(string $name, string $svg): int
    {
        $db    = Factory::getContainer()->get(DatabaseInterface::class);
        $group = self::GROUP;
        $query = $db->getQuery(true)->select($db->quoteName('id'))->from($db->quoteName('#__gridbox_custom_user_icons'))
            ->where($db->quoteName('title') . ' = :title')->where($db->quoteName('group') . ' = :group')->where($db->quoteName('path') . ' = :path')
            // the same SVG too: an icon uploaded under the same name is the site's own, not this one
            ->where($db->quoteName('svg_path') . ' = :svg')
            ->bind(':title', $name)->bind(':group', $group)->bind(':path', $group)->bind(':svg', $svg)->order($db->quoteName('id'));
        $id = (int) $db->setQuery($query, 0, 1)->loadResult();
        if ($id > 0) {
            return $id;
        }
        $row = (object) ['title' => $name, 'group' => $group, 'path' => $group, 'svg_path' => $svg];
        $db->insertObject('#__gridbox_custom_user_icons', $row, 'id');

        return (int) $row->id;
    }

    /**
     * A page of the site: the stylesheets of Gridbox 2's fonts the server no longer has are taken from MerTools'
     * copy (Gridbox 3 still links them when a page uses their classes, also with the fonts gone).
     */
    public function fontFallback(string $html): string
    {
        if (!str_contains($html, 'library/icons/')) {
            return $html;
        }
        $copy = Uri::root(true) . '/media/plg_system_mertools/icons/';

        return preg_replace_callback('#(["\'])((?:https?:)?//[^"\'<>]*?/|/|)templates/gridbox/library/icons/(' . implode('|', self::SHEETS) . ')\.css(\?[^"\'<>]*)?\1#',
            static function (array $m) use ($copy): string {
                static $missing = [];
                $missing[$m[3]] ??= !is_file(JPATH_ROOT . '/templates/gridbox/library/icons/' . $m[3] . '.css');

                return $missing[$m[3]] ? $m[1] . $copy . $m[3] . '.css?' . MerTools::VERSION . $m[1] : $m[0];
            }, $html) ?? $html;
    }
}
