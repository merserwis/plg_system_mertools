<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Customers' data encrypted (the page Customers' data): the key and its password, the rounds that seal
 * what is due (VaultStore), and what the password opens: the data of the orders or submissions ticked in
 * the lists of Gridbox and Forms, their files, an export in an encrypted ZIP. The password comes with
 * each request and is never kept; after five wrong ones in a row the vault stays shut for 15 minutes.
 */

namespace Merserwis\Plugin\System\MerTools\Feature;

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\User\UserHelper;
use Joomla\Database\DatabaseInterface;
use Merserwis\Plugin\System\MerTools\Extension\MerTools;
use Merserwis\Plugin\System\MerTools\Tool\Tick;
use Merserwis\Plugin\System\MerTools\Tool\VaultBox;
use Merserwis\Plugin\System\MerTools\Tool\VaultStore;

final class Vault extends Feature
{
    /** what a list opens, asked by whoever may edit in it: type => [component, view] */
    private const LISTS = ['orders' => ['com_gridbox', 'orders'], 'forms' => ['com_baforms', 'submissions']];

    private const TRIES = 5;

    private const SHUT = 900;

    private ?VaultStore $store = null;

    public function store(): VaultStore
    {
        if ($this->store === null) {
            $params = ComponentHelper::getParams('com_baforms');
            $folder = static fn (string $key, string $default) => trim(str_replace('\\', '/', (string) $params->get($key, $default)), '/ ') ?: $default;
            $this->store = new VaultStore(Factory::getContainer()->get(DatabaseInterface::class), JPATH_ROOT, [
                'uploads' => [$folder('uploads_storage', 'images/baforms/uploads'), $folder('signature_storage', 'images/baforms/signatures'), $folder('pdf_storage', 'images/baforms/pdf')],
                'legacy'  => $folder('uploaded_path', 'images') . '/baforms',
            ], max(1, min(365, (int) $this->plugin->params->get('vault_days') ?: VaultStore::DAYS)), (string) $this->plugin->app()->get('offset', 'UTC'));
        }

        return $this->store;
    }

    /** the key when data is being sealed with it, else null */
    private function activeKey(): ?array
    {
        $key = VaultBox::supported() ? $this->store()->meta('key') : null;

        return $key && !empty($key['active']) ? $key : null;
    }

    // ---------------------------------------------------------------- the rounds

    /** A form of Balbooa Forms sent: its submission sealed as soon as Forms has finished with it (it ends the request itself). */
    public function watchForms(): void
    {
        $input = $this->plugin->app()->getInput();
        if ($input->getCmd('option') !== 'com_baforms' || $input->getMethod() !== 'POST') {
            return;
        }
        register_shutdown_function(function (): void {
            try {
                if ($this->activeKey()) {
                    // where PHP cannot let the visitor go first, they do not wait for a round at work
                    $done = $this->plugin->finishResponse();
                    $this->store()->locked('vault', $done ? 5 : 0, function () use ($done): void {
                        // read again: encryption may have been turned off while this waited
                        if ($key = $this->activeKey()) {
                            $out = ['forms' => 0, 'errors' => 0, 'done' => true];
                            $this->store()->sealForms($key['public'], microtime(true) + ($done ? 5 : 1), $out);
                        }
                    });
                }
            } catch (\Throwable $e) {
                // the next round seals it
            }
        });
    }

    /** After a page of the site, every 15 minutes. */
    public function tick(): void
    {
        $tick = Tick::claim(MerTools::cacheBase() . '/mertools-vault-tick', 900);
        if (!$tick) {
            return;
        }
        try {
            if ($this->activeKey()) {
                $this->round($this->plugin->finishResponse() ? 20.0 : 3.0, false);
            }
        } catch (\Throwable $e) {
        }
    }

    /** null while another request is at work, or when encryption is off */
    private function round(float $seconds, bool $now): ?array
    {
        // exports Gridbox and Forms left in the temporary folder: written there in the clear, deleted by them only when downloaded
        $tmp = (string) $this->plugin->app()->get('tmp_path');
        foreach ($tmp === '' ? [] : ['gridbox-orders-*.csv', 'baform-*.csv', 'baform-*.xml'] as $pattern) {
            foreach (glob($tmp . '/' . $pattern) ?: [] as $file) {
                if ((@filemtime($file) ?: time()) < time() - 3600) {
                    @unlink($file);
                }
            }
        }

        return $this->store()->locked('vault', $now ? 10 : 0, fn () => ($key = $this->activeKey()) ? $this->store()->run($key['public'], microtime(true) + $seconds, $now) : null);
    }

    // ---------------------------------------------------------------- the lists of Gridbox and Forms

    /** The buttons Show data and Export data in the list of orders and of submissions. */
    public function revealScript(): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $type  = array_search([$input->getCmd('option'), $input->getCmd('view')], self::LISTS, true);
        if ($type === false || $input->getCmd('format', 'html') !== 'html' || $input->getCmd('tmpl', '') === 'component' || $input->getCmd('layout', 'default') !== 'default'
            || !$app->getIdentity()?->authorise('core.edit', self::LISTS[$type][0]) || empty($this->store()->meta('key')['used'])) {
            return;
        }
        $body = (string) $app->getBody();
        $pos  = strripos($body, '</body>');
        if ($pos === false) {
            return;
        }
        $this->plugin->loadLanguage();
        $texts = [];
        foreach (['SHOW', 'EXPORT', 'EXPORT_ALL', 'EXPORT_SOME', 'PASSWORD', 'OPEN', 'CLOSE', 'WORKING', 'ERROR', 'TICK', 'NOTHING', 'DOWNLOAD', 'ZIP', 'ZIP_HINT', 'FILES'] as $key) {
            $texts[$key] = Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_' . $key);
        }
        $cfg  = ['type' => $type, 'texts' => $texts, 'url' => Uri::base(true) . '/index.php', 'token' => Session::getFormToken()];
        $tail = '<script type="application/json" id="mertools-reveal-config">' . json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)
            . '</script><script src="' . Uri::root(true) . '/media/plg_system_mertools/js/mertools-reveal' . (JDEBUG ? '' : '.min') . '.js?' . MerTools::VERSION . '" defer></script>';
        $app->setBody(substr($body, 0, $pos) . $tail . substr($body, $pos));
    }

    /** vault_show, vault_export, vault_file: checked here, not by the right to edit plugins */
    public function handleListAction(string $action): void
    {
        $app   = $this->plugin->app();
        $input = $app->getInput();
        $user  = $app->getIdentity();
        $type  = $input->post->getCmd('type', '');
        if ($input->getMethod() !== 'POST' || !isset(self::LISTS[$type]) || !$user || !$user->authorise('core.edit', self::LISTS[$type][0]) || !Session::checkToken('request')) {
            $this->plugin->sendJson(['success' => false, 'message' => Text::_('JERROR_ALERTNOAUTHOR')], 403);
        }
        try {
            if (!VaultBox::supported()) {
                throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_NO_SODIUM'));
            }
            $ids    = array_values(array_unique(array_filter(array_map('intval', explode(',', $input->post->getString('ids', ''))), static fn (int $id) => $id > 0)));
            $secret = $this->unlock();
            if ($action === 'vault_file') {
                $this->sendFile($type, $input->post->getString('path', ''), $secret);
            }
            if ($action === 'vault_export') {
                $answer = $this->export($type, $ids, $secret);
            } else {
                $answer = ['items' => $type === 'forms' ? $this->store()->readForms($ids, $secret) : $this->store()->readOrders($ids, $secret)];
                $this->log('SHOWN', $type . ' (' . \count($ids) . '): ' . implode(', ', $ids));
            }
        } catch (\Throwable $e) {
            $this->plugin->sendJson(['success' => false, 'message' => $e->getMessage()]);
        }
        $this->plugin->sendJson(['success' => true] + $answer);
    }

    /** A file of an order or a submission as it was sent, never written to the disk on the way. */
    private function sendFile(string $type, string $rel, #[\SensitiveParameter] string $secret): void
    {
        $path = $this->store()->file($type, $rel);
        if ($path === null) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_NO_FILE'));
        }
        // read whole first: once a part has gone out, a damaged file could not be told from a good one
        $sealed = VaultBox::isSealedFile($path, VaultBox::publicOf($secret));
        if ($sealed && !VaultBox::readFile($path, $secret, static function (string $chunk): void {
        })) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
        }
        $this->log('SHOWN', $rel);
        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        if ($sealed) {
            VaultBox::readFile($path, $secret, static function (string $chunk): void {
                echo $chunk;
            });
        } else {
            readfile($path);
        }
        $this->plugin->app()->close();
    }

    /** @return array{name: string, password: string, data: string, count: int} the ZIP (base64) and its own password, made for it */
    private function export(string $type, array $ids, #[\SensitiveParameter] string $secret): array
    {
        if (!class_exists(\ZipArchive::class) || !\defined('ZipArchive::EM_AES_256') || !\ZipArchive::isEncryptionMethodSupported(\ZipArchive::EM_AES_256)) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_NO_ZIP'));
        }
        @set_time_limit(300);
        $ids   = $ids ?: $this->store()->allIds($type);
        $items = [];
        foreach (array_chunk($ids, 200) as $part) {
            array_push($items, ...($type === 'forms' ? $this->store()->readForms($part, $secret) : $this->store()->readOrders($part, $secret)));
        }
        $base  = ($type === 'forms' ? 'forms-' : 'orders-') . gmdate('Y-m-d-His');
        // easy to read out and type: no letters or digits alike
        $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
        $pass  = '';
        for ($i = 0; $i < 20; $i++) {
            $pass .= ($i && $i % 5 === 0 ? '-' : '') . $chars[random_int(0, \strlen($chars) - 1)];
        }
        // the archive encrypts as it is written: nothing in the clear reaches the disk
        $file = rtrim((string) $this->plugin->app()->get('tmp_path') ?: sys_get_temp_dir(), '/') . '/mertools-' . bin2hex(random_bytes(8)) . '.zip';
        $zip  = new \ZipArchive();
        try {
            if ($zip->open($file, \ZipArchive::CREATE | \ZipArchive::EXCL) !== true || !$zip->addFromString($base . '.csv', $this->csv($type, $items))
                || !$zip->setEncryptionName($base . '.csv', \ZipArchive::EM_AES_256, $pass) || !$zip->close()) {
                throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_NO_ZIP'));
            }
            $data = file_get_contents($file) ?: throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
        } finally {
            @unlink($file);
        }
        $this->log('EXPORTED', $type . ': ' . \count($items));

        return ['name' => $base . '.zip', 'password' => $pass, 'data' => base64_encode($data), 'count' => \count($items)];
    }

    private function csv(string $type, array $items): string
    {
        $head = $type === 'forms' ? ['ID', 'FORM', 'DATE'] : ['NUMBER', 'DATE', 'STATUS', 'TOTAL', 'CURRENCY'];
        $head = array_map(static fn (string $k) => Text::_('PLG_SYSTEM_MERTOOLS_VAULT_CSV_' . $k), $head);
        // a column for each title of a field met
        $titles = [];
        foreach ($items as $item) {
            foreach ($item['fields'] as [$title]) {
                $titles[$title] ??= \count($titles);
            }
        }
        $out = fopen('php://memory', 'w+');
        // Excel splits columns by ; where the decimal sign is a comma
        $sep  = str_starts_with($this->plugin->app()->getLanguage()->getTag(), 'en') ? ',' : ';';
        $safe = static fn ($v) => preg_match('/^[=+\-@\t\r\n]/', (string) $v) && !is_numeric($v) ? "'" . $v : (string) $v;
        $line = static fn (array $row) => fputcsv($out, array_map($safe, $row), $sep, '"', '');
        fwrite($out, "\xEF\xBB\xBF");
        $line([...$head, ...array_map('strval', array_keys($titles))]);
        foreach ($items as $item) {
            $row = array_fill(0, \count($titles), '');
            foreach ($item['fields'] as [$title, $value]) {
                $i       = $titles[$title];
                $row[$i] = $row[$i] === '' ? $value : $row[$i] . ' | ' . $value;
            }
            $line([...($type === 'forms' ? [$item['id'], $item['title'], $item['date']]
                : [$item['title'], $item['date'], $item['status'], $item['total'], $item['currency']]), ...$row]);
        }
        rewind($out);

        return (string) stream_get_contents($out);
    }

    // ---------------------------------------------------------------- the panel

    public function handleAction(string $action): void
    {
        $post  = $this->plugin->app()->getInput()->post;
        $store = $this->store();
        try {
            if (!VaultBox::supported()) {
                throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_NO_SODIUM'));
            }
            $extra = [];
            switch ($action) {
                case 'vault_setup':
                    $store->ensureTable();
                    $password = $this->newPassword((string) $post->get('new', '', 'raw'));
                    $extra    = $store->locked('vault', 10, function () use ($store, $password): array {
                        // a key once in use is never made again: what it sealed would be lost
                        if (!empty($store->meta('key')['used'])) {
                            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_HAS_KEY'));
                        }
                        [$key, $recovery] = VaultBox::create($password);
                        // tried before anything is sealed with it
                        if (VaultBox::unseal(VaultBox::seal('test', $key['public']), (string) VaultBox::open($key, $recovery)) !== 'test' || VaultBox::open($key, $password) === null) {
                            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
                        }
                        $store->setMeta('key', $key);

                        return ['recovery' => $recovery, 'id' => $key['public']];
                    }) ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_BUSY'));
                    break;
                case 'vault_confirm':
                    $id = (string) $post->get('id', '', 'raw');
                    $store->locked('vault', 25, function () use ($store, $id): bool {
                        $key = $store->meta('key') ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
                        // the key of the recovery key just saved, not one made by somebody else since
                        if (empty($key['used']) && !hash_equals($key['public'], $id)) {
                            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_OTHER_KEY'));
                        }
                        // files put back so far are sealed again: the next time all of them are gone through
                        $store->dropMeta('back');
                        $store->dropMeta('missing');
                        $store->setMeta('key', ['used' => true, 'active' => true] + $key);

                        return true;
                    }) ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_BUSY'));
                    $this->log('ON', '');
                    break;
                case 'vault_run':
                    $this->activeKey() ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
                    @set_time_limit(90);
                    $extra = ['result' => $this->round(20.0, true) ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_BUSY'))];
                    break;
                case 'vault_password':
                    $secret   = $this->unlock();
                    $password = $this->newPassword((string) $post->get('new', '', 'raw'));
                    $store->locked('vault', 25, function () use ($store, $secret, $password): bool {
                        $key = VaultBox::wrap($secret, $password) + $this->keyOf($secret);
                        if (VaultBox::open($key, $password) === null) {
                            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
                        }
                        $store->setMeta('key', $key);

                        return true;
                    }) ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_BUSY'));
                    $this->log('PASSWORD', '');
                    break;
                case 'vault_off':
                    $secret = $this->unlock();
                    @set_time_limit(90);
                    $extra = ['result' => $store->locked('vault', 25, function () use ($store, $secret): array {
                        // first: nothing sealed again while it is being put back
                        $store->setMeta('key', ['active' => false] + $this->keyOf($secret));
                        $result = $store->restore($secret, microtime(true) + 20);
                        if ($result['done'] && !$result['errors']) {
                            array_map([$store, 'dropMeta'], ['key', 'seen', 'scan', 'folders', 'missing']);
                        }

                        return $result;
                    }) ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_BUSY'))];
                    if ($extra['result']['done'] && !$extra['result']['errors']) {
                        $this->log('OFF', '');
                    }
                    break;
            }
            $key    = $store->meta('key');
            $state  = empty($key['used']) ? 'none' : (empty($key['active']) ? 'off' : 'on');
            $extra += ['state' => $state, 'stats' => $state === 'none' ? null : $store->stats()];
        } catch (\Throwable $e) {
            $this->plugin->sendJson(['success' => false, 'message' => $e->getMessage()]);
        }
        $this->plugin->sendJson(['success' => true] + $extra);
    }

    /** The key as it is now, read under the lock: another request may have removed or changed it since the password was checked. */
    private function keyOf(#[\SensitiveParameter] string $secret): array
    {
        $key = $this->store()->meta('key');

        return $key && VaultBox::open($key, bin2hex($secret)) !== null ? $key : throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
    }

    /** The secret key for the password sent, or an exception with the reason. */
    private function unlock(): string
    {
        $password = (string) $this->plugin->app()->getInput()->post->get('password', '', 'raw');
        $store    = $this->store();
        // one try at a time: tries sent together would all pass the count
        $secret = $store->locked('vault_open', 10, function () use ($store, $password): string {
            $key   = $store->meta('key') ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ERROR'));
            $fails = $store->meta('fails') ?? ['n' => 0, 'at' => 0];
            if ($fails['n'] >= self::TRIES && $fails['at'] > time() - self::SHUT) {
                throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_SHUT'));
            }
            $secret = $password === '' ? null : VaultBox::open($key, $password);
            if ($secret === null) {
                // after the pause the count starts again
                $store->setMeta('fails', ['n' => ($fails['at'] > time() - self::SHUT ? $fails['n'] : 0) + 1, 'at' => time()]);
                $this->log('REFUSED', '');
                throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_WRONG'));
            }
            if ($fails['n']) {
                $store->dropMeta('fails');
            }

            return $secret;
        });

        return $secret ?? throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_BUSY'));
    }

    /** A password good enough for the vault: long, and not the one of an account of the administrator. */
    private function newPassword(#[\SensitiveParameter] string $password): string
    {
        if (mb_strlen($password) < VaultBox::MIN_PASSWORD || \count(array_unique(mb_str_split($password))) < 8) {
            throw new \RuntimeException(Text::sprintf('PLG_SYSTEM_MERTOOLS_VAULT_UI_SHORT', VaultBox::MIN_PASSWORD));
        }
        // the example of the page the panel links to: the first one anybody would try
        if (str_contains((string) preg_replace('/[^a-z]/', '', strtolower($password)), 'correcthorsebatterystaple')) {
            throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_EXAMPLE'));
        }
        $db     = Factory::getContainer()->get(DatabaseInterface::class);
        $groups = array_filter($db->setQuery('SELECT ' . $db->quoteName('id') . ' FROM ' . $db->quoteName('#__usergroups'))->loadColumn(),
            static fn ($id) => Access::checkGroup((int) $id, 'core.login.admin') || Access::checkGroup((int) $id, 'core.admin'));
        $hashes = $groups ? $db->setQuery('SELECT DISTINCT u.' . $db->quoteName('password') . ' FROM ' . $db->quoteName('#__users') . ' AS u INNER JOIN '
            . $db->quoteName('#__user_usergroup_map') . ' AS m ON m.user_id = u.id WHERE u.block = 0 AND m.group_id IN (' . implode(',', array_map('intval', $groups)) . ')')->loadColumn() : [];
        foreach ($hashes as $hash) {
            if ($hash !== '' && UserHelper::verifyPassword($password, $hash)) {
                throw new \RuntimeException(Text::_('PLG_SYSTEM_MERTOOLS_VAULT_UI_ACCOUNT'));
            }
        }

        return $password;
    }

    /** Joomla's User Actions Log: who opened what, and the wrong passwords */
    private function log(string $what, string $title): void
    {
        try {
            $user = $this->plugin->app()->getIdentity();
            $this->plugin->app()->bootComponent('com_actionlogs')->getMVCFactory()->createModel('Actionlog', 'Administrator', ['ignore_request' => true])->addLog([[
                'action'      => $what,
                'title'       => mb_strimwidth($title, 0, 10000, '…'),
                'userid'      => $user->id,
                'username'    => $user->username,
                'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
            ]], 'PLG_SYSTEM_MERTOOLS_ACTIONLOG_VAULT_' . $what, 'plg_system_mertools.vault', $user->id);
        } catch (\Throwable $e) {
        }
    }
}
