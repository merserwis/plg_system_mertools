<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Gridbox 3's editor (view=editor): the Google fonts the site uses (the theme, pages, system pages, apps,
 * Gridbox's global library) put in Gridbox's library of fonts where it lacks them, before the editor reads
 * it, so a typography's "Family" shows the font it has (Tool/FontList). Gridbox 2's editor showed it by name;
 * Gridbox 3's lists the library's fonts only. A row is what Gridbox's own Add of a Google font makes.
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Tool\FontList;
use Merserwis\Plugin\System\MerTools\Tool\GridboxStamp;

final class FontLibrary extends Feature
{
    public function sync(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $user  = $app->getIdentity();
        if ($input->getCmd('option') !== 'com_gridbox' || $input->getCmd('view') !== 'editor' || !$user || $user->guest || !GridboxStamp::three()) {
            return;
        }
        // whoever the editor lets in: Gridbox's Edit, or the edit of this page (its own permissions) or app layout
        if (!$user->authorise('core.edit', 'com_gridbox') && !$this->plugin->locks()->mayEdit($user, $input->getString('edit_type', ''), $input->getInt('id'))) {
            return;
        }
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        if (!$this->missing($db)) {
            return;
        }
        // two editors opened at once must not both add a font (the table has no unique key): the reading and
        // the adding again under a lock of the database, one site's (a server may hold several)
        $lock = $db->quote(substr('mertools_fonts_' . md5(JPATH_ROOT . '|' . $db->getPrefix()), 0, 64));
        if ((int) $db->setQuery('SELECT GET_LOCK(' . $lock . ', 5)')->loadResult() !== 1) {
            return;
        }
        try {
            foreach ($this->missing($db) as [$font, $style]) {
                $row = (object) ['font' => $font, 'styles' => $style, 'custom_src' => ''];
                $db->insertObject('#__gridbox_fonts', $row);
            }
        } finally {
            $db->setQuery('SELECT RELEASE_LOCK(' . $lock . ')')->loadResult();
        }
    }

    /** @return list<array{0: string, 1: string}> the [font, style] the library lacks */
    private function missing(DatabaseInterface $db): array
    {
        $library = [];
        foreach ($db->setQuery($db->getQuery(true)->select($db->quoteName(['font', 'styles']))->from($db->quoteName('#__gridbox_fonts')))->loadRowList() as [$font, $style]) {
            $library[$font][$style] = true;
        }

        return FontList::missing($this->lists($db), $library, static fn () => FontList::google(JPATH_ROOT . '/components/com_gridbox/libraries/google-fonts/font.json'));
    }

    /** the fonts' lists Gridbox keeps (JSON), each once */
    private function lists(DatabaseInterface $db): \Generator
    {
        $q = fn (string $column, string $table) => $db->getQuery(true)->select('DISTINCT ' . $db->quoteName($column))->from($db->quoteName($table))
            ->where($db->quoteName($column) . ' LIKE ' . $db->quote('{%'));
        $queries = [
            $q('fonts', '#__gridbox_pages'),
            $q('fonts', '#__gridbox_system_pages'),
            $q('app_fonts', '#__gridbox_app'),
            $q('page_fonts', '#__gridbox_app'),
            $db->getQuery(true)->select($db->quoteName('key'))->from($db->quoteName('#__gridbox_api'))->where($db->quoteName('service') . ' = ' . $db->quote('library_font')),
        ];
        foreach ($queries as $query) {
            try {
                yield from $db->setQuery($query)->loadColumn();
            } catch (\Throwable $e) {
                // a table or column this Gridbox does not have
            }
        }
        $styles = $db->getQuery(true)->select($db->quoteName('params'))->from($db->quoteName('#__template_styles'))
            ->where($db->quoteName('template') . ' = ' . $db->quote('gridbox'))->where($db->quoteName('client_id') . ' = 0');
        foreach ($db->setQuery($styles)->loadColumn() as $params) {
            $fonts = json_decode((string) $params)->fonts ?? null;
            if (\is_string($fonts)) {
                yield $fonts;
            }
        }
    }
}
