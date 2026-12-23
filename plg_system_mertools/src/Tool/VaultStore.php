<?php

/**
 * @package     Merserwis.Plugin
 * @subpackage  System.mertools
 *
 * Customers' data of Gridbox's orders and of Balbooa Forms, sealed in the database: the original goes
 * encrypted (VaultBox) to #__mertools_vault and a mask takes its place in the table of Gridbox or
 * Forms, so their lists, windows, exports and e-mails show the mask without being changed.
 *
 *  - An order is sealed once it is finished (completed, refunded, cancelled) or older than the days set (30), never
 *    while one of its bookings is still to come; the e-mails of a status need the customer's address, so
 *    an order finished only now waits for the next round, and for its delayed e-mails.
 *  - The files a customer added to an ordered product are sealed with the order, their names too (Gridbox
 *    keeps those with the file and again with the product of the order).
 *  - A submission of Forms is sealed at once (Forms works on what it has in memory), its files later:
 *    they are read from the disk by its e-mails.
 *  - The original is written and read back before the mask replaces it. An entry is known by its order
 *    and field, not by its row: Gridbox deletes and adds the rows again when an order is edited. A mask
 *    or nothing saved by such an edit never replaces the original, a new value does.
 *  - What Gridbox or Forms deletes is deleted here too.
 *
 * The table also keeps the wrapped key (source meta), so it must outlive an uninstall of MerTools.
 */

namespace Merserwis\Plugin\System\MerTools\Tool;

\defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class VaultStore
{
    /** the setting vault_days when it was never saved */
    public const DAYS = 30;

    /** a file younger than this may still be on its way to an e-mail */
    private const FILE_AGE = 600;

    /** how long a field must be missing before its original is given up, when everything is put back */
    private const MISSING = 300;

    private const TABLE = '#__mertools_vault';

    private const INFO = '#__gridbox_store_order_customer_info';

    private const ORDER_FILES = '#__gridbox_store_product_attachments';

    /** Gridbox's own folder of them, not a setting */
    private const ORDER_FOLDER = 'components/com_gridbox/assets/uploads/attachments';

    /** fields of an order that are not the customer's data, or (the country) needed by Gridbox as they are */
    private const PLAIN_TYPES = "'country','headline','acceptance'";

    private ?array $tables = null;

    /** @param array{uploads: string[], legacy: string} $folders the folders of Forms' files, relative to $root */
    public function __construct(private DatabaseInterface $db, private string $root, private array $folders, private int $days = self::DAYS, private string $zone = 'UTC')
    {
    }

    public function ensureTable(): void
    {
        $this->db->setQuery('CREATE TABLE IF NOT EXISTS `' . self::TABLE . '` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT, `source` VARCHAR(8) NOT NULL,'
            . ' `ref` VARCHAR(64) NOT NULL, `parent` INT UNSIGNED NOT NULL DEFAULT 0, `mask` TEXT NOT NULL, `sealed` MEDIUMTEXT NOT NULL,'
            . ' PRIMARY KEY (`id`), UNIQUE KEY `idx_ref` (`source`, `ref`), KEY `idx_parent` (`source`, `parent`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci')->execute();
        $this->tables = null;
    }

    // ---------------------------------------------------------------- the key and the notes

    /**
     * A note of the vault, null when there is none — or no table yet; a failed query is an exception, never
     * "no key". key: the wrapped key; fails: wrong passwords; seen: orders due at the last round; last: what
     * it did; folders: where files were sealed; scan, back: how far the last pass got and what failed in it;
     * missing: entries without a row while everything is put back.
     */
    public function meta(string $name): ?array
    {
        if (!$this->has(self::TABLE)) {
            return null;
        }
        $value = $this->db->setQuery('SELECT `sealed` FROM `' . self::TABLE . "` WHERE `source` = 'meta' AND `ref` = " . $this->db->quote($name))->loadResult();

        return $value === null ? null : (array) json_decode((string) $value, true);
    }

    public function setMeta(string $name, array $value): void
    {
        $this->put('meta', $name, 0, '', (string) json_encode($value));
    }

    public function dropMeta(string $name): void
    {
        $this->db->setQuery('DELETE FROM `' . self::TABLE . "` WHERE `source` = 'meta' AND `ref` = " . $this->db->quote($name))->execute();
    }

    /** the work of $do by one request at a time (of this site); null when another has it */
    public function locked(string $name, int $wait, callable $do): mixed
    {
        $lock = $this->db->quote(substr('mertools_' . $name . '_' . md5($this->root . '|' . $this->db->getPrefix()), 0, 64));
        if ((int) $this->db->setQuery('SELECT GET_LOCK(' . $lock . ', ' . $wait . ')')->loadResult() !== 1) {
            return null;
        }
        try {
            return $do();
        } finally {
            try {
                $this->db->setQuery('SELECT RELEASE_LOCK(' . $lock . ')')->loadResult();
            } catch (\Throwable $e) {
                // the connection is gone and the lock with it; what broke it is the error to tell
            }
        }
    }

    // ---------------------------------------------------------------- sealing

    /**
     * One round, until $deadline (microtime): what is due sealed, what Gridbox and Forms deleted
     * forgotten. $now: asked for by hand, without waiting a round for the orders finished only now.
     *
     * @return array{orders: int, forms: int, files: int, errors: int, done: bool}
     */
    public function run(string $public, float $deadline, bool $now): array
    {
        $out  = ['orders' => 0, 'forms' => 0, 'files' => 0, 'errors' => 0, 'done' => true];
        $held = $this->heldFiles($now);
        $this->sealForms($public, $deadline, $out);
        if ($this->has(self::INFO)) {
            $due  = $this->dueOrders();
            $seen = $this->meta('seen')['orders'] ?? [];
            foreach ($now ? $due : array_intersect($due, $seen) as $id) {
                if (microtime(true) > $deadline) {
                    $out['done'] = false;
                    break;
                }
                // on their own: a file that cannot be sealed must not leave the customer's data in the clear
                foreach (['sealOrder', 'sealOrderFiles'] as $step) {
                    try {
                        $this->$step($id, $public);
                        $out['orders'] += $step === 'sealOrder' ? 1 : 0;
                    } catch (\Throwable $e) {
                        $out['errors']++;
                    }
                }
            }
            $this->setMeta('seen', ['orders' => $due]);
            $out['done'] = $out['done'] && \count($due) < 2000;
            $this->forgetRemembered();
        }
        $this->sealFiles($public, $held, $deadline, $out);
        $this->purge();
        $this->setMeta('last', ['at' => time()] + $out);

        return $out;
    }

    /** the submissions of Forms and the names of their files; new ones first */
    public function sealForms(string $public, float $deadline, array &$out): void
    {
        if (!$this->has('#__baforms_submissions')) {
            return;
        }
        $this->noteFolders();
        $v = 'LEFT JOIN `' . self::TABLE . '` AS v ON v.`source` = ';
        // an entry has its mask set once the submission is masked: a round cut between the two is finished by the next one
        $this->each('SELECT s.`id`, s.`message`, v.`id` AS vault FROM `#__baforms_submissions` AS s ' . $v
            . "'form' AND v.`ref` = CONCAT('', s.`id`) WHERE (v.`id` IS NULL OR v.`mask` = '') AND s.`id` < %d ORDER BY s.`id` DESC LIMIT 200",
            $deadline, $out, function (object $row) use ($public, &$out): void {
                $mask = VaultBox::maskForm($row->message);
                if ($mask === null) {
                    throw new \RuntimeException('Unreadable submission');
                }
                // masked already (a mask masked is the same): the original in the vault stays
                $plain = !$row->vault || $mask !== $row->message;
                // before the files: a sealed one must have its entry, or it would be forgotten when all is put back
                if ($plain) {
                    $this->put('form', (string) $row->id, (int) $row->id, '', VaultBox::seal($row->message, $public));
                }
                foreach (VaultBox::formFields($row->message) as $field) {
                    // Forms 1 kept the name of a file in the message
                    if (($field->type ?? '') === 'upload' && \is_string($field->message ?? null) && $field->message !== '') {
                        $file = $this->legacyFile($field->message);
                        if ($file !== null && !VaultBox::isSealedFile($file, $public) && !VaultBox::sealFile($file, $public)) {
                            throw new \RuntimeException('File not sealed');
                        }
                    }
                }
                if ($plain) {
                    $this->db->setQuery('UPDATE `#__baforms_submissions` SET `message` = ' . $this->db->quote($mask) . ' WHERE `id` = ' . (int) $row->id)->execute();
                }
                $this->db->setQuery('UPDATE `' . self::TABLE . "` SET `mask` = '1' WHERE `source` = 'form' AND `ref` = '" . (int) $row->id . "'")->execute();
                $out['forms']++;
            });
        if (!$this->has('#__baforms_submissions_attachments')) {
            return;
        }
        $this->each('SELECT a.`id`, a.`name`, a.`submission_id` FROM `#__baforms_submissions_attachments` AS a ' . $v
            . "'name' AND v.`ref` = CONCAT('', a.`id`) WHERE (v.`id` IS NULL OR CAST(a.`name` AS BINARY) <> CAST(v.`mask` AS BINARY)) AND a.`submission_id` > 0 AND a.`id` < %d ORDER BY a.`id` DESC LIMIT 200",
            $deadline, $out, function (object $row) use ($public): void {
                $mask = VaultBox::maskFile($row->name);
                $this->put('name', (string) $row->id, (int) $row->submission_id, $mask, VaultBox::seal($row->name, $public));
                $this->db->setQuery('UPDATE `#__baforms_submissions_attachments` SET `name` = ' . $this->db->quote($mask) . ' WHERE `id` = ' . (int) $row->id)->execute();
            });
    }

    /** $do for every row of the query (its %d: the last id seen), a row that fails counted and left as it is */
    private function each(string $query, float $deadline, array &$out, callable $do): void
    {
        $last = PHP_INT_MAX;
        while ($rows = $this->db->setQuery(\sprintf($query, $last))->loadObjectList()) {
            foreach ($rows as $row) {
                if (microtime(true) > $deadline) {
                    $out['done'] = false;

                    return;
                }
                $last = (int) $row->id;
                try {
                    $do($row);
                } catch (\Throwable $e) {
                    $out['errors']++;
                }
            }
        }
    }

    /** the orders to seal, at most 2000 a round @return int[] */
    private function dueOrders(): array
    {
        $final = implode(',', array_map(fn ($key) => $this->db->quote((string) $key), array_keys($this->finalStatuses())));
        // Gridbox writes the dates of orders and bookings in the zone of the site
        $now   = new \DateTimeImmutable('now', new \DateTimeZone($this->zone));
        $cut   = $this->db->quote($now->modify('-' . $this->days . ' days')->format('Y-m-d H:i:s'));
        $ready = 'o.`date` < ' . $cut . ' OR (o.`status` IN (' . $final . ')'
            . ($this->has('#__gridbox_email_delay') ? ' AND NOT EXISTS (SELECT 1 FROM `#__gridbox_email_delay` AS d WHERE d.`order_id` = o.`id`)' : '') . ')';
        $ready = '((' . $ready . ')'
            . ($this->has('#__gridbox_store_bookings') ? ' AND NOT EXISTS (SELECT 1 FROM `#__gridbox_store_bookings` AS b WHERE b.`order_id` = o.`id` AND b.`start_date` >= '
                . $this->db->quote($now->format('Y-m-d')) . ')' : '') . ')';
        $list = fn (string $sql) => array_map('intval', $this->db->setQuery($sql)->loadColumn());
        $due  = $list('SELECT DISTINCT i.`order_id` ' . $this->plainInfo() . ' AND (o.`id` IS NULL OR ' . $ready . ') ORDER BY i.`order_id` LIMIT 2000');
        if ($this->has(self::ORDER_FILES)) {
            $due = array_merge($due, $list('SELECT DISTINCT m.`order_id` ' . $this->plainFiles() . ' INNER JOIN `#__gridbox_store_orders` AS o ON o.`id` = m.`order_id`'
                . ' WHERE ' . self::PLAIN_FILE . ' AND ' . $ready . ' LIMIT 2000'));
        }

        return array_values(array_unique($due));
    }

    /** the fields of orders not sealed yet, or changed by Gridbox since; the reference as in infoRows() */
    private function plainInfo(): string
    {
        return 'FROM (SELECT `id`, `order_id`, `customer_id`, `type`, `value`, ROW_NUMBER() OVER (PARTITION BY `order_id`, `customer_id` ORDER BY `id`) AS n FROM `' . self::INFO . '`) AS i'
            . ' LEFT JOIN `#__gridbox_store_orders` AS o ON o.`id` = i.`order_id`'
            . ' LEFT JOIN `' . self::TABLE . "` AS v ON v.`source` = 'info' AND v.`ref` = CONCAT(i.`order_id`, ':', i.`customer_id`, IF(i.n > 1, CONCAT(':', i.n), ''))"
            . ' WHERE i.`type` NOT IN (' . self::PLAIN_TYPES . ")"
            . " AND ((v.`id` IS NULL AND i.`value` <> '') OR (v.`id` IS NOT NULL AND CAST(i.`value` AS BINARY) <> CAST(v.`mask` AS BINARY)))";
    }

    /** with plainFiles(): a file of an order not sealed yet, or named anew since */
    private const PLAIN_FILE = '(v.`id` IS NULL OR CAST(a.`name` AS BINARY) <> CAST(v.`mask` AS BINARY))';

    /** the files customers added to ordered products, with their entries */
    private function plainFiles(): string
    {
        return 'FROM `' . self::ORDER_FILES . '` AS a INNER JOIN `#__gridbox_store_cart_attachments_map` AS m ON m.`id` = a.`attachment_id` AND m.`order_id` > 0'
            . ' LEFT JOIN `' . self::TABLE . "` AS v ON v.`source` = 'file' AND v.`ref` = CONCAT('', a.`id`)";
    }

    /** the entry first, so a sealed file always has one, the name last: one cut half-way is still due */
    private function sealOrderFiles(int $id, string $public): void
    {
        if (!$this->has(self::ORDER_FILES)) {
            return;
        }
        foreach ($this->db->setQuery('SELECT a.`id`, a.`name`, a.`filename`, v.`mask` ' . $this->plainFiles() . ' WHERE m.`order_id` = ' . $id)->loadObjectList() as $row) {
            if ($row->name === $row->mask) {
                continue;
            }
            $mask = VaultBox::maskFile($row->name);
            if ($row->mask === null || $mask !== $row->name) {
                $this->put('file', (string) $row->id, $id, $mask, VaultBox::seal($row->name, $public));
            }
            $path = $this->orderFile($row->filename);
            if ($path !== null && !VaultBox::isSealedFile($path, $public) && !VaultBox::sealFile($path, $public)) {
                throw new \RuntimeException('File not sealed');
            }
            if (!$this->nameOrderFile($id, (int) $row->id, $mask)) {
                throw new \RuntimeException('Name not masked');
            }
        }
    }

    /** the name of a file in both places Gridbox keeps it; false when it was not written */
    private function nameOrderFile(int $order, int $id, string $name): bool
    {
        foreach ($this->db->setQuery('SELECT `id`, `extra_options` FROM `#__gridbox_store_order_products` WHERE `order_id` = ' . $order . " AND `extra_options` LIKE '%attachments%'")->loadObjectList() as $row) {
            $extra = json_decode($row->extra_options);
            $found = false;
            foreach ((array) ($extra->items ?? []) as $item) {
                foreach (\is_object($item) ? (array) ($item->attachments ?? []) : [] as $file) {
                    if (\is_object($file) && (int) ($file->id ?? 0) === $id && isset($file->name)) {
                        $file->name = $name;
                        $found      = true;
                    }
                }
            }
            if ($found && !$this->write('#__gridbox_store_order_products', 'extra_options', (int) $row->id, (string) json_encode($extra))) {
                return false;
            }
        }

        return $this->write(self::ORDER_FILES, 'name', $id, $name);
    }

    private function orderFile(string $name): ?string
    {
        $path = $this->root . '/' . self::ORDER_FOLDER . '/' . $name;

        return $name !== '' && $name === basename($name) && is_file($path) ? $path : null;
    }

    private function sealOrder(int $id, string $public): void
    {
        $kept = $this->entries('info', [$id]);
        foreach ($this->infoRows([$id]) as $row) {
            if (str_contains(self::PLAIN_TYPES, "'" . $row->type . "'")) {
                continue;
            }
            $entry = $kept[$row->ref] ?? null;
            if ($entry && $row->value === $entry->mask) {
                continue;
            }
            if ($entry && ($row->value === '' || VaultBox::isMasked($row->value))) {
                // an edit of the order saved the mask changed, or nothing (a list has no such choice)
                $mask = $entry->mask;
            } elseif ($row->value === '') {
                continue;
            } else {
                $mask = VaultBox::mask($row->value, VaultBox::isName($row->title));
                $this->put('info', $row->ref, $id, $mask, VaultBox::seal($row->value, $public));
            }
            // only the value just read: one saved meanwhile waits for the next round
            $this->db->setQuery('UPDATE `' . self::INFO . '` SET `value` = ' . $this->db->quote($mask) . ' WHERE `id` = ' . (int) $row->id
                . ' AND CAST(`value` AS BINARY) = CAST(' . $this->db->quote($row->value) . ' AS BINARY)')->execute();
        }
    }

    /** The fields of orders with the reference of each: order:field, a repeated field with its turn too. */
    private function infoRows(array $ids): array
    {
        $rows = $this->db->setQuery('SELECT `id`, `order_id`, `customer_id`, `title`, `type`, `value` FROM `' . self::INFO . '` WHERE `order_id` IN ('
            . implode(',', array_map('intval', $ids)) . ') ORDER BY `order_id`, `id`')->loadObjectList();
        $seen = [];
        foreach ($rows as $row) {
            $row->value = (string) $row->value;
            $row->ref   = $row->order_id . ':' . $row->customer_id;
            $turn       = $seen[$row->ref] = ($seen[$row->ref] ?? 0) + 1;
            $row->ref .= $turn > 1 ? ':' . $turn : '';
        }

        return $rows;
    }

    /** the entries of the vault of some orders or submissions, by reference */
    private function entries(string $source, array $parents): array
    {
        return $parents ? $this->db->setQuery('SELECT `ref`, `mask`, `sealed` FROM `' . self::TABLE . '` WHERE `source` = ' . $this->db->quote($source)
            . ' AND `parent` IN (' . implode(',', array_map('intval', $parents)) . ')')->loadObjectList('ref') : [];
    }

    /** Written and read back: a server that cuts long values silently must not cost the original. */
    private function put(string $source, string $ref, int $parent, string $mask, string $sealed): void
    {
        $q = fn (string $v) => $this->db->quote($v);
        $this->db->setQuery('INSERT INTO `' . self::TABLE . '` (`source`, `ref`, `parent`, `mask`, `sealed`) VALUES (' . $q($source) . ', ' . $q($ref) . ', ' . $parent . ', '
            . $q($mask) . ', ' . $q($sealed) . ') ON DUPLICATE KEY UPDATE `parent` = VALUES(`parent`), `mask` = VALUES(`mask`), `sealed` = VALUES(`sealed`)')->execute();
        $back = $this->db->setQuery('SELECT `sealed` FROM `' . self::TABLE . '` WHERE `source` = ' . $q($source) . ' AND `ref` = ' . $q($ref))->loadResult();
        if ($back !== $sealed) {
            throw new \RuntimeException('The vault did not keep an entry');
        }
    }

    /**
     * What Gridbox remembers of its logged-in customers for their next order: a plain copy, deleted. The
     * country stays (the tax and shipping of the cart), and so does all of a customer with a subscription:
     * Gridbox makes the orders of its renewals from it.
     */
    private function forgetRemembered(): void
    {
        if (!$this->has('#__gridbox_store_user_info')) {
            return;
        }
        $this->db->setQuery('DELETE u FROM `#__gridbox_store_user_info` AS u LEFT JOIN `#__gridbox_store_customer_info` AS c ON c.`id` = u.`customer_id`'
            . " WHERE (c.`id` IS NULL OR c.`type` <> 'country')"
            . ($this->has('#__gridbox_store_subscriptions') ? ' AND NOT EXISTS (SELECT 1 FROM `#__gridbox_store_subscriptions` AS s WHERE s.`user_id` = u.`user_id`)' : ''))->execute();
    }

    /** the entries of orders, submissions and files that are no more */
    private function purge(): void
    {
        $gone = 'DELETE v FROM `' . self::TABLE . '` AS v LEFT JOIN ';
        if ($this->has(self::INFO)) {
            // both: Gridbox deletes the fields of an order it is editing before it adds them again
            $this->db->setQuery($gone . '`#__gridbox_store_orders` AS o ON o.`id` = v.`parent` LEFT JOIN `' . self::INFO . "` AS i ON i.`order_id` = v.`parent`"
                . " WHERE v.`source` = 'info' AND o.`id` IS NULL AND i.`id` IS NULL")->execute();
        }
        if ($this->has(self::ORDER_FILES)) {
            $this->db->setQuery($gone . '`' . self::ORDER_FILES . "` AS a ON v.`ref` = CONCAT('', a.`id`) WHERE v.`source` = 'file' AND a.`id` IS NULL")->execute();
        }
        if ($this->has('#__baforms_submissions')) {
            $this->db->setQuery($gone . "`#__baforms_submissions` AS s ON s.`id` = v.`parent` WHERE v.`source` IN ('form', 'name') AND s.`id` IS NULL")->execute();
        }
    }

    // ---------------------------------------------------------------- files

    /** The folders of Forms' settings and those files were sealed in before: a folder changed there must not hide them. */
    private function folders(string $kind): array
    {
        return array_values(array_unique([...(array) $this->folders[$kind], ...($this->meta('folders')[$kind] ?? [])]));
    }

    private function noteFolders(): void
    {
        // only those that are there: one missing when all is put back then means files out of reach
        $there = fn (string $folder) => is_dir($this->root . '/' . $folder);
        $all   = $this->meta('folders') ?? ['uploads' => [], 'legacy' => []];
        foreach ($all as $kind => $known) {
            $all[$kind] = array_values(array_unique([...$known, ...array_filter((array) $this->folders[$kind], $there)]));
        }
        if ($all !== $this->meta('folders')) {
            $this->setMeta('folders', $all);
        }
    }

    /**
     * Forms' files of every form: attachments, signatures, PDF copies, and the copies MerTools' compression
     * kept of them; always in the same order, so a round goes on after the file $after of the one before.
     */
    private function files(?string $after): \Generator
    {
        $dirs = [];
        foreach ($this->folders('uploads') as $folder) {
            foreach ([$this->root . '/' . $folder, ...(glob($this->root . '/media/mertools-originals/*/' . $folder, GLOB_ONLYDIR) ?: [])] as $dir) {
                array_push($dirs, ...(glob($dir . '/form-*', GLOB_ONLYDIR) ?: []));
            }
        }
        $dirs = array_values(array_unique($dirs));
        $from = $after === null ? false : array_search(\dirname($after), $dirs, true);
        foreach (\array_slice($dirs, (int) $from) as $i => $dir) {
            $names = @scandir($dir) ?: [];
            sort($names, SORT_STRING);
            foreach ($names as $name) {
                $path = $dir . '/' . $name;
                if (($i === 0 && $from !== false && strcmp($name, basename($after)) <= 0) || $name[0] === '.' || preg_match('/^index\.html?$|\.mtv$/', $name)
                    || !is_file($path) || is_link($path)) {
                    continue;
                }
                yield $path;
            }
        }
    }

    /** Files uploaded in a form not sent yet, or sent just now (these not by hand, where all sent are meant): Forms still has them to put in its e-mails. @return array<string, int> */
    private function heldFiles(bool $now): array
    {
        return $this->has('#__baforms_submissions_attachments') ? array_flip($this->db->setQuery("SELECT CONCAT('form-', a.`form_id`, '/', a.`filename`) FROM `#__baforms_submissions_attachments` AS a"
            . ' LEFT JOIN `' . self::TABLE . "` AS v ON v.`source` = 'name' AND v.`ref` = CONCAT('', a.`id`) WHERE v.`id` IS NULL" . ($now ? ' AND COALESCE(a.`submission_id`, 0) = 0' : '') . ' AND a.`date` > '
            . $this->db->quote(gmdate('Y-m-d H:i:s', time() - 2 * 86400)))->loadColumn()) : [];
    }

    private function sealFiles(string $public, array $held, float $deadline, array &$out): void
    {
        $note   = $this->meta('scan') ?? [];
        $last   = $note['at'] ?? null;
        $errors = (int) ($note['errors'] ?? 0);
        $before = time() - self::FILE_AGE;
        foreach ($this->files($last) as $path) {
            if (microtime(true) > $deadline) {
                $out['done'] = false;
                $this->setMeta('scan', ['at' => $last, 'errors' => $errors]);

                return;
            }
            if (@filemtime($path) < $before && !isset($held[basename(\dirname($path)) . '/' . basename($path)]) && !VaultBox::isSealedFile($path, $public)) {
                VaultBox::sealFile($path, $public) ? $out['files']++ : $errors++;
            }
            $last = $path;
        }
        // with those of the parts before
        $out['errors'] += $errors;
        $this->dropMeta('scan');
    }

    private function legacyFile(string $name): ?string
    {
        foreach ($name === basename($name) ? $this->folders('legacy') : [] as $folder) {
            if (is_file($this->root . '/' . $folder . '/' . $name)) {
                return $this->root . '/' . $folder . '/' . $name;
            }
        }

        return null;
    }

    /** the full path of a file of an order or a submission named by the panel (relative to the site), null for any other */
    public function file(string $type, string $rel): ?string
    {
        if ($type === 'orders') {
            return str_starts_with($rel, self::ORDER_FOLDER . '/') ? $this->orderFile(substr($rel, \strlen(self::ORDER_FOLDER) + 1)) : null;
        }
        foreach ($this->folders('uploads') as $folder) {
            if (preg_match('#^' . preg_quote($folder, '#') . '/form-\d+/[^/\\\\]+$#', $rel) && !str_contains($rel, '..') && is_file($this->root . '/' . $rel)) {
                return $this->root . '/' . $rel;
            }
        }
        $legacy = $this->folders['legacy'] . '/';

        return str_starts_with($rel, $legacy) ? $this->legacyFile(substr($rel, \strlen($legacy))) : null;
    }

    // ---------------------------------------------------------------- reading

    /**
     * Orders with their customers' data in the clear, in the order of $ids.
     *
     * @return list<array{id: int, title: string, date: string, status: string, total: string, currency: string, fields: list<array{0: string, 1: string}>, files: list<array{0: string, 1: string}>}>
     */
    public function readOrders(array $ids, #[\SensitiveParameter] string $secret): array
    {
        if (!$ids) {
            return [];
        }
        $statuses = $this->statuses();
        $orders   = $this->db->setQuery('SELECT `id`, `order_number`, `date`, `status`, `total`, `currency_symbol` FROM `#__gridbox_store_orders` WHERE `id` IN ('
            . implode(',', array_map('intval', $ids)) . ')')->loadObjectList('id');
        $kept     = $this->entries('info', $ids);
        $fields   = [];
        foreach ($this->infoRows($ids) as $row) {
            if (\in_array($row->type, ['headline', 'acceptance'], true)) {
                continue;
            }
            $entry = $kept[$row->ref] ?? null;
            $value = $row->value;
            if ($entry && ($value === $entry->mask || $value === '' || VaultBox::isMasked($value))) {
                $value = VaultBox::unseal($entry->sealed, $secret) ?? $value;
            }
            if ($row->type === 'country') {
                $value = $this->country($value);
            }
            if ($value !== '') {
                $fields[$row->order_id][] = [$row->title, $value];
            }
        }
        $files = [];
        if ($this->has(self::ORDER_FILES)) {
            foreach ($this->db->setQuery('SELECT a.`name`, a.`filename`, m.`order_id`, v.`sealed` ' . $this->plainFiles() . ' WHERE m.`order_id` IN ('
                . implode(',', array_map('intval', $ids)) . ') ORDER BY a.`id`')->loadObjectList() as $f) {
                $files[$f->order_id][] = [($f->sealed === null ? null : VaultBox::unseal($f->sealed, $secret)) ?? $f->name, self::ORDER_FOLDER . '/' . $f->filename];
            }
        }
        $out = [];
        foreach ($ids as $id) {
            if ($o = $orders[$id] ?? null) {
                $out[] = ['id' => (int) $id, 'title' => (string) $o->order_number, 'date' => (string) $o->date, 'status' => $statuses[$o->status] ?? (string) $o->status,
                    'total' => (string) $o->total, 'currency' => (string) $o->currency_symbol, 'fields' => $fields[$id] ?? [], 'files' => $files[$id] ?? []];
            }
        }

        return $out;
    }

    /** Submissions with their answers in the clear; files: [title, name, path relative to the site]. */
    public function readForms(array $ids, #[\SensitiveParameter] string $secret): array
    {
        if (!$ids) {
            return [];
        }
        $list  = implode(',', array_map('intval', $ids));
        $rows  = $this->db->setQuery('SELECT `id`, `title`, `message`, `date_time` FROM `#__baforms_submissions` WHERE `id` IN (' . $list . ')')->loadObjectList('id');
        $kept  = $this->entries('form', $ids);
        $names = $this->entries('name', $ids);
        $files = [];
        if ($this->has('#__baforms_submissions_attachments')) {
            foreach ($this->db->setQuery('SELECT `id`, `submission_id`, `form_id`, `name`, `filename` FROM `#__baforms_submissions_attachments` WHERE `submission_id` IN (' . $list . ') ORDER BY `id`')->loadObjectList() as $f) {
                $name = isset($names[$f->id]) ? VaultBox::unseal($names[$f->id]->sealed, $secret) : null;
                $path = '/form-' . (int) $f->form_id . '/' . $f->filename;
                // left in the folder of before when Forms was given another one
                $in   = array_filter($this->folders('uploads'), fn (string $folder) => is_file($this->root . '/' . $folder . $path));
                $files[$f->submission_id][] = [$name ?? $f->name, (reset($in) ?: $this->folders['uploads'][0]) . $path];
            }
        }
        $out = [];
        foreach ($ids as $id) {
            if (!$row = $rows[$id] ?? null) {
                continue;
            }
            $message = isset($kept[$id]) ? VaultBox::unseal($kept[$id]->sealed, $secret) ?? $row->message : $row->message;
            $fields  = [];
            $own     = $files[$id] ?? [];
            foreach (VaultBox::formFields($message) ?? [] as $f) {
                $value = \is_string($f->message ?? null) ? $f->message : '';
                $type  = $f->type ?? '';
                if ($value === '' || $type === 'total') {
                    continue;
                }
                if ($type === 'signature') {
                    $own[] = [basename($value), $value];
                } elseif ($type === 'upload') {
                    $own[] = [$value, $this->folders['legacy'] . '/' . $value];
                } else {
                    $fields[] = [(string) ($f->title ?? ''), self::plainText($value)];
                }
            }
            $out[] = ['id' => (int) $id, 'title' => (string) $row->title, 'date' => (string) $row->date_time, 'fields' => $fields, 'files' => $own];
        }

        return $out;
    }

    /** every order shown in Gridbox's list, or every submission @return int[] */
    public function allIds(string $type): array
    {
        return array_map('intval', $this->db->setQuery($type === 'forms' ? 'SELECT `id` FROM `#__baforms_submissions` ORDER BY `id` DESC'
            : 'SELECT `id` FROM `#__gridbox_store_orders` WHERE `published` = 1 ORDER BY `id` DESC')->loadColumn());
    }

    /** An answer of Forms (text with a few tags of its own) as plain text; typed text with < in it stays whole. */
    private static function plainText(string $value): string
    {
        $value = (string) preg_replace('#^<a href="tel:[^"]*">(.*)</a>$#s', '$1', $value, 1, $phone);

        return trim(str_replace(['<br>', '<br />'], "\n", $phone ? html_entity_decode($value, ENT_QUOTES, 'UTF-8') : $value));
    }

    /** a country of an order: names as JSON (Gridbox 2) or the ids of its places (Gridbox 3) */
    private function country(string $value): string
    {
        $names = json_decode($value);
        if (\is_object($names)) {
            return implode(', ', array_filter([(string) ($names->country ?? ''), (string) ($names->region ?? '')]));
        }
        if (!preg_match('/^\d+(,\d+)*$/', $value) || !class_exists(\Balbooa\Component\Gridbox\Administrator\Model\LocationsModel::class)) {
            return $value;
        }
        try {
            return implode(', ', array_column((new \Balbooa\Component\Gridbox\Administrator\Model\LocationsModel())->getByIds(explode(',', $value)), 'title'));
        } catch (\Throwable $e) {
            return $value;
        }
    }

    // ---------------------------------------------------------------- back in the clear

    /**
     * Everything put back where it was, until $deadline; asked again until done. An entry of which the
     * row is gone, or has a new value since, only leaves the vault.
     *
     * @return array{done: bool, errors: int}
     */
    public function restore(#[\SensitiveParameter] string $secret, float $deadline): array
    {
        // what failed in an earlier part of this pass counts too: the key must stay
        $note    = ($this->meta('back') ?? []) + ['id' => 0, 'at' => null, 'errors' => 0];
        $missing = $this->meta('missing') ?? [];
        $public  = VaultBox::publicOf($secret);
        $pause   = function () use (&$note, &$missing): array {
            $this->setMeta('back', $note);
            $this->setMeta('missing', $missing);

            return ['done' => false, 'errors' => $note['errors']];
        };
        while ($rows = $this->db->setQuery('SELECT * FROM `' . self::TABLE . "` WHERE `source` <> 'meta' AND `id` > " . (int) $note['id'] . ' ORDER BY `id` LIMIT 200')->loadObjectList()) {
            foreach ($rows as $row) {
                if (microtime(true) > $deadline) {
                    return $pause();
                }
                $plain = VaultBox::unseal($row->sealed, $secret);
                $back  = $plain === null ? false : $this->putBack($row, $plain, $secret);
                if ($back === null) {
                    // Gridbox may be saving the order right now: it deletes the fields and adds them again, with
                    // the masks; the entry goes only when the field is still not there some minutes later
                    $missing[$row->id] ??= time();
                    $back = time() - $missing[$row->id] >= self::MISSING;
                }
                if ($back) {
                    $this->db->setQuery('DELETE FROM `' . self::TABLE . '` WHERE `id` = ' . (int) $row->id)->execute();
                } else {
                    $note['errors']++;
                }
                $note['id'] = (int) $row->id;
            }
        }
        if ($note['at'] === null) {
            // a folder where files were sealed and now cannot be read: not the same as no files
            foreach ($this->meta('folders')['uploads'] ?? [] as $folder) {
                foreach ([$this->root . '/' . $folder, ...(glob($this->root . '/' . $folder . '/form-*', GLOB_ONLYDIR) ?: [])] as $dir) {
                    $note['errors'] += @scandir($dir) === false ? 1 : 0;
                }
            }
        }
        foreach ($this->files($note['at']) as $path) {
            if (microtime(true) > $deadline) {
                return $pause();
            }
            if (!is_readable($path) || (VaultBox::isSealedFile($path, $public) && !VaultBox::restoreFile($path, $secret))) {
                $note['errors']++;
            }
            $note['at'] = $path;
        }
        $this->dropMeta('back');
        $this->setMeta('missing', $missing);

        return ['done' => true, 'errors' => $note['errors']];
    }

    /** the original in its place, read back there before its entry goes; null when its row is not there */
    private function putBack(object $entry, string $plain, #[\SensitiveParameter] string $secret): ?bool
    {
        if ($entry->source === 'info') {
            foreach ($this->infoRows([(int) $entry->parent]) as $row) {
                if ($row->ref === $entry->ref) {
                    return $row->value === $entry->mask || $row->value === '' || VaultBox::isMasked($row->value) ? $this->write(self::INFO, 'value', (int) $row->id, $plain) : true;
                }
            }

            return $this->db->setQuery('SELECT 1 FROM `#__gridbox_store_orders` WHERE `id` = ' . (int) $entry->parent)->loadResult() ? null : true;
        }
        if ($entry->source === 'file') {
            $path = $this->orderFile((string) $this->db->setQuery('SELECT `filename` FROM `' . self::ORDER_FILES . '` WHERE `id` = ' . (int) $entry->ref)->loadResult());

            return $this->openFile($path, [self::ORDER_FOLDER], $secret) && $this->nameOrderFile((int) $entry->parent, (int) $entry->ref, $plain);
        }
        if ($entry->source === 'name') {
            return $this->write('#__baforms_submissions_attachments', 'name', (int) $entry->ref, $plain);
        }
        foreach (VaultBox::formFields($plain) ?? [] as $field) {
            if (($field->type ?? '') === 'upload' && \is_string($field->message ?? null) && $field->message !== ''
                && !$this->openFile($this->legacyFile($field->message), $this->meta('folders')['legacy'] ?? [], $secret)) {
                return false;
            }
        }

        return $this->write('#__baforms_submissions', 'message', (int) $entry->ref, $plain);
    }

    /** A file in the clear again, or gone; false while it, or a folder it may be in, cannot be read: its entry must stay. */
    private function openFile(?string $path, array $folders, #[\SensitiveParameter] string $secret): bool
    {
        if ($path === null) {
            return !array_filter($folders, fn (string $folder) => @scandir($this->root . '/' . $folder) === false);
        }

        return is_readable($path) && (!VaultBox::isSealedFile($path, VaultBox::publicOf($secret)) || VaultBox::restoreFile($path, $secret));
    }

    private function write(string $table, string $column, int $id, string $value): bool
    {
        $this->db->setQuery('UPDATE `' . $table . '` SET `' . $column . '` = ' . $this->db->quote($value) . ' WHERE `id` = ' . $id)->execute();
        $back = $this->db->setQuery('SELECT `' . $column . '` FROM `' . $table . '` WHERE `id` = ' . $id)->loadResult();

        return $back === null || $back === $value;
    }

    // ---------------------------------------------------------------- figures

    /** Each order and submission counted once: sealed in part, or changed since, it is a plain one. @return array{orders: int, ordersPlain: int, forms: int, formsPlain: int, last: ?array, days: int, statuses: string[]} */
    public function stats(): array
    {
        $count = fn (string $sql) => (int) $this->db->setQuery($sql)->loadResult();
        $sent  = $this->has('#__baforms_submissions');
        // a submission deleted since keeps its entry until the next round: it is not one of those sealed
        $forms = $count('SELECT COUNT(*) FROM `' . self::TABLE . '` AS v' . ($sent ? ' INNER JOIN `#__baforms_submissions` AS s ON s.`id` = v.`parent`' : '')
            . " WHERE v.`source` = 'form' AND v.`mask` <> ''");
        $plain = $this->has(self::INFO) ? $this->db->setQuery('SELECT DISTINCT i.`order_id` ' . $this->plainInfo())->loadColumn() : [];
        if ($this->has(self::ORDER_FILES)) {
            $plain = array_unique([...$plain, ...$this->db->setQuery('SELECT DISTINCT m.`order_id` ' . $this->plainFiles()
                . ' INNER JOIN `#__gridbox_store_orders` AS o ON o.`id` = m.`order_id` WHERE ' . self::PLAIN_FILE)->loadColumn()]);
        }
        $vault = $this->db->setQuery('SELECT DISTINCT `parent` FROM `' . self::TABLE . "` WHERE `source` = 'info'")->loadColumn();

        return [
            'orders'      => \count(array_diff($vault, $plain)),
            'ordersPlain' => \count($plain),
            'forms'       => $forms,
            'formsPlain'  => $sent ? $count('SELECT COUNT(*) FROM `#__baforms_submissions`') - $forms : 0,
            'last'        => $this->meta('last'),
            'days'        => $this->days,
            'statuses'    => array_values($this->finalStatuses()),
        ];
    }

    /** the statuses after which the shop is done with an order: key => title; the whole title, as "Refund requested" is not one */
    public function finalStatuses(): array
    {
        $all   = $this->statuses();
        $final = array_filter($all, static fn (string $title, string $key) => \in_array($key, ['completed', 'refunded'], true)
            || preg_match('/^(order |zam[oó]wienie )?(cancell?ed|refunded|completed|anulowan\w|zwr[oó]con\w|zrealizowan\w|zako[nń]czon\w)$/iu', trim($title)), ARRAY_FILTER_USE_BOTH);

        return $final + ['completed' => 'Completed', 'refunded' => 'Refunded'];
    }

    /** the shop's statuses of orders, key => title: a table in Gridbox 3, the store's settings in Gridbox 2 */
    private function statuses(): array
    {
        if ($this->has('#__gridbox_store_order_statuses')) {
            $list = $this->db->setQuery('SELECT `key`, `title` FROM `#__gridbox_store_order_statuses`')->loadObjectList();
        } elseif ($this->has('#__gridbox_api')) {
            $list = json_decode((string) $this->db->setQuery("SELECT `key` FROM `#__gridbox_api` WHERE `service` = 'store'")->loadResult())->statuses ?? [];
        }
        $out = [];
        foreach ($list ?? [] as $s) {
            $out[(string) ($s->key ?? '')] = (string) ($s->title ?? '');
        }

        return $out;
    }

    private function has(string $table): bool
    {
        $this->tables ??= array_flip($this->db->getTableList());

        return isset($this->tables[$this->db->replacePrefix($table)]);
    }
}
