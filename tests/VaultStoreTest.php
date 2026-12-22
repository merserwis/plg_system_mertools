<?php

/*
 * The parts of Tool/VaultStore that need no database: the files gone through in rounds (each going on
 * where the one before stopped), the paths a request may name, and the statuses after which an order is
 * sealed. The rest is in tests/integration/vault.test.js.
 */

namespace Joomla\Database {
    interface DatabaseInterface
    {
    }
}

namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../plg_system_mertools/src/Tool/VaultBox.php';
    require __DIR__ . '/../plg_system_mertools/src/Tool/VaultStore.php';

    use Merserwis\Plugin\System\MerTools\Tool\VaultStore;

    $fail  = 0;
    $check = function (string $label, $got, $exp) use (&$fail) {
        $ok = $got === $exp;
        $fail += $ok ? 0 : 1;
        printf("%s %-64s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . json_encode($got) . ' exp=' . json_encode($exp));
    };

    /** the shop's statuses and nothing else */
    $db = new class implements Joomla\Database\DatabaseInterface {
        public array $titles = [];
        public function getTableList() { return ['x_gridbox_store_order_statuses']; }
        public function replacePrefix($sql) { return str_replace('#__', 'x_', $sql); }
        public function setQuery($sql) { return $this; }
        public function loadObjectList() { return array_map(fn ($t, $k) => (object) ['key' => 'k' . $k, 'title' => $t], $this->titles, array_keys($this->titles)); }
    };

    $root = sys_get_temp_dir() . '/mt-vault-' . getmypid();
    $all  = [];
    foreach (['form-1' => ['10.txt', '9.txt', 'a.txt', 'index.html', 'x.mtv'], 'form-10' => ['b.txt'], 'form-2' => [], 'form-3' => ['1.txt', '2.txt']] as $dir => $names) {
        mkdir("$root/up/$dir", 0777, true);
        foreach ($names as $n) {
            touch("$root/up/$dir/$n");
            preg_match('/index|mtv/', $n) || $all[] = "$root/up/$dir/$n";
        }
    }
    mkdir("$root/components/com_gridbox/assets/uploads/attachments", 0777, true);
    touch("$root/components/com_gridbox/assets/uploads/attachments/o.pdf");
    touch("$root/configuration.php");
    $store = new VaultStore($db, $root, ['uploads' => ['up'], 'legacy' => 'old/baforms']);
    $files = fn (?string $after) => iterator_to_array((new ReflectionMethod($store, 'files'))->invoke($store, $after), false);
    $check('every file once', $files(null), $all);
    $check('after each file the ones left', array_map($files, $all), array_map(fn ($i) => array_slice($all, $i + 1), array_keys($all)));
    unlink($all[1]);
    $check('after a file deleted since', $files($all[1]), array_slice($all, 2));
    $check('from the start when its folder is gone', $files("$root/up/form-9/z.txt"), array_values(array_diff($all, [$all[1]])));

    // the age of an order in the zone of the shop, in which Gridbox writes its dates
    $due = new class extends stdClass implements Joomla\Database\DatabaseInterface {
        public string $sql = '';
        public function getTableList() { return []; }
        public function replacePrefix($sql) { return $sql; }
        public function quote($v) { return "'" . $v . "'"; }
        public function setQuery($sql) { $this->sql .= $sql; return $this; }
        public function loadColumn() { return []; }
    };
    foreach (['America/New_York', 'Asia/Tokyo'] as $zone) {
        $due->sql = '';
        (new ReflectionMethod(VaultStore::class, 'dueOrders'))->invoke(new VaultStore($due, $root, [], 5, $zone));
        preg_match("/`date` < '([^']+)'/", $due->sql, $m);
        $check("the age of an order, $zone", abs(strtotime(($m[1] ?? '1970-01-01') . ' ' . $zone) - (time() - 5 * 86400)) <= 3601, true);
    }

    // back in the clear: a file that is gone, and one whose folder cannot be read now
    $open = fn (?string $path, array $folders) => (new ReflectionMethod($store, 'openFile'))->invoke($store, $path, $folders, str_repeat('k', 32));
    set_error_handler(fn () => true);
    $check('a file gone, its folder there or not', [$open(null, ['up']), $open(null, ['up', 'away'])], [true, false]);
    restore_error_handler();

    $order = 'components/com_gridbox/assets/uploads/attachments/';
    $check('paths of a request', [
        $store->file('forms', 'up/form-3/1.txt') !== null, $store->file('orders', $order . 'o.pdf') !== null,
        $store->file('orders', 'up/form-3/1.txt'), $store->file('forms', $order . 'o.pdf'), $store->file('orders', $order . '../../../../../configuration.php'),
        $store->file('forms', 'up/form-3/../../configuration.php'), $store->file('forms', 'configuration.php'), $store->file('orders', $order),
    ], [true, true, null, null, null, null, null, null]);

    $db->titles = $yes = ['Canceled', 'Cancelled', 'Refunded', 'Anulowane', 'Zamówienie anulowane', 'Zwrócone', 'Zrealizowane', 'Zakończone'];
    $check('statuses after which the shop is done', array_values(array_unique(array_intersect($store->finalStatuses(), $yes))), $yes);
    $db->titles = $no = ['Refund requested', 'Oczekuje na zwrot', 'Zwrot w toku', 'Cancellation requested', 'Częściowo zrealizowane', 'Processing', 'New'];
    $check('statuses of an order still handled', array_values(array_intersect($store->finalStatuses(), $no)), []);

    exec('rm -rf ' . escapeshellarg($root));
    echo $fail ? "$fail FAILED\n" : "ALL PASS\n";
    exit($fail ? 1 : 0);
}
