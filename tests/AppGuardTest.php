<?php

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/AppGuard.php';

use Merserwis\Plugin\System\MerTools\Tool\AppGuard;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-60s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : 'got=' . var_export($got, true) . ' exp=' . var_export($exp, true));
};

$parts = sys_get_temp_dir() . '/mt-parts-' . getmypid();
@mkdir($parts);
foreach (['old.jsonl.gz.part' => 2 * 86400, 'new.jsonl.gz.part' => 60, 'old.jsonl.gz' => 2 * 86400] as $name => $age) {
    touch($parts . '/' . $name, time() - $age);
}
$check('a copy never finished: removed after a day', [AppGuard::dropParts($parts, time() - 86400), array_values(array_diff(scandir($parts), ['.', '..']))],
    [1, ['new.jsonl.gz.part', 'old.jsonl.gz']]);
array_map('unlink', glob($parts . '/*'));
rmdir($parts);
$check('the same row: every value', AppGuard::same(['id' => 5, 'page_id' => '7', 'author_id' => '2', 'extra' => 'x'], ['id' => '5', 'page_id' => '7', 'author_id' => '2']), true);
$check('another row with the id', AppGuard::same(['id' => 5, 'page_id' => '7', 'author_id' => '3'], ['id' => '5', 'page_id' => '7', 'author_id' => '2']), false);
$check('NULL is not an empty text', AppGuard::same(['id' => 5, 'note' => null], ['id' => '5', 'note' => '']), false);
$check('X of a card is a deletion', AppGuard::isDeleteTask('pages.deleteGridboxAppItem'), true);
$check('toolbar delete is a deletion', AppGuard::isDeleteTask(' Pages.DeleteApp '), true);
$check('apps.deleteApp is a deletion', AppGuard::isDeleteTask('apps.deleteApp'), true);
$check('trash of pages is not', AppGuard::isDeleteTask('pages.addTrash'), false);
$check('category delete is not', AppGuard::isDeleteTask('apps.deleteCategory'), false);
$check('G3: Delete in the list of apps', AppGuard::isDeleteTask('content.delete'), true);
$check('G3: Delete in the menu of an app', AppGuard::isDeleteTask('content.contextDelete'), true);
$check('G3: a category deletion is not', AppGuard::isDeleteTask('app.deleteCategory'), false);
$check('G2 ids: blog', AppGuard::deleteIds('pages.deleteGridboxAppItem', ['blog' => 5, 'cid' => ['9']]), [5]);
$check('G3 ids: the menu of one', AppGuard::deleteIds('content.contextDelete', ['context-item' => '7', 'blog' => 5]), [7]);
$check('G3 ids: the ticked ones', AppGuard::deleteIds('content.delete', ['cid' => ['3', '3', ' 8']]), [3, 8]);
$check('G3 ids: anything but numbers refused (Gridbox puts cid into SQL)', AppGuard::deleteIds('content.delete', ['cid' => ['3', '0 OR 1=1']]), null);
$check('G3 ids: negative refused', AppGuard::deleteIds('content.delete', ['cid' => ['-1']]), null);
$check('G3 ids: an array inside refused', AppGuard::deleteIds('content.delete', ['cid' => [['3']]]), null);
$check('G3 ids: none ticked', AppGuard::deleteIds('content.delete', ['cid' => []]), []);

$check('locked by default', AppGuard::deletable(3, true, []), false);
$check('chosen app may go', AppGuard::deletable(3, true, ['3', '7']), true);
$check('other app stays locked', AppGuard::deletable(4, true, ['3']), false);
$check('protection off', AppGuard::deletable(4, false, []), true);

$check('folder default', AppGuard::folder('', '/srv/site', '/srv/site/administrator'), '/srv/site/administrator/backups/mertools');
$check('folder relative', AppGuard::folder('backups/gb/', '/srv/site', '/srv/site/administrator'), '/srv/site/backups/gb');
$check('folder ./relative', AppGuard::folder('./bk', '/srv/site', '/srv/site/administrator'), '/srv/site/bk');
$check('folder absolute', AppGuard::folder('/home/u/copies', '/srv/site', '/x'), '/home/u/copies');
$check('folder windows', AppGuard::folder('C:\\copies\\', '/srv/site', '/x'), 'C:/copies');

$check('name ok', AppGuard::validName('app-3-sklep-test-20261016-114159-9690b0c9.jsonl.gz'), true);
$check('name without slug', AppGuard::validName('app-12-20261016-114159-9690b0c9.jsonl.gz'), true);
$check('name climbing out', AppGuard::validName('../app-3-x-20261016-114159-9690b0c9.jsonl.gz'), false);
$check('name other file', AppGuard::validName('configuration.php'), false);
$check('name .part', AppGuard::validName('app-3-x-20261016-114159-9690b0c9.jsonl.gz.part'), false);
$check('name with 32 random digits (1.7.0)', AppGuard::validName('app-3-sklep-20261016-114159-9690b0c99690b0c99690b0c99690b0c9.jsonl.gz'), true);
$check('name with 12 random digits', AppGuard::validName('app-3-sklep-20261016-114159-9690b0c99690.jsonl.gz'), false);

// copies that the web server may hand out (it ignores .htaccess / web.config)
$check('nginx, folder in the site', AppGuard::exposed('/srv/site/administrator/backups/mertools', '/srv/site', 'nginx/1.24.0'), true);
$check('nginx, folder outside', AppGuard::exposed('/home/u/copies', '/srv/site', 'nginx/1.24.0'), false);
$check('nginx, folder next to the site', AppGuard::exposed('/srv/site-copies', '/srv/site', 'nginx'), false);
$check('Apache, folder in the site', AppGuard::exposed('/srv/site/administrator/backups/mertools', '/srv/site/', 'Apache/2.4.62 (Debian)'), false);
$check('LiteSpeed', AppGuard::exposed('/srv/site/bk', '/srv/site', 'LiteSpeed'), false);
$check('IIS', AppGuard::exposed('C:/inetpub/site/bk', 'C:\\inetpub\\site', 'Microsoft-IIS/10.0'), false);
$check('Caddy', AppGuard::exposed('/srv/site/bk', '/srv/site', 'Caddy'), true);
$check('unknown server', AppGuard::exposed('/srv/site/bk', '/srv/site', ''), true);

$check('path css', AppGuard::safePath('components/com_gridbox/assets/css/storage/style-5.css'), true);
$check('path upload', AppGuard::safePath('components/com_gridbox/assets/uploads/app-3/plik ze spacją.pdf'), true);
$check('path climbing', AppGuard::safePath('components/com_gridbox/assets/uploads/../../../../configuration.php'), false);
$check('path elsewhere', AppGuard::safePath('images/a.jpg'), false);
$check('path absolute', AppGuard::safePath('/components/com_gridbox/assets/uploads/a'), false);
$check('path backslash', AppGuard::safePath('components/com_gridbox/assets/uploads/a\\..\\b'), false);
$check('path nul', AppGuard::safePath("components/com_gridbox/assets/uploads/a\0.php"), false);
$check('path double slash', AppGuard::safePath('components/com_gridbox/assets/uploads//a'), false);

$files = AppGuard::appFiles(3, [10, 11], [['app_id' => 3, 'filename' => 'f.pdf'], ['app_id' => 3, 'filename' => '../x.php']], ['c.jpg'], ['r.png']);
$check('files of an app', $files, [
    'components/com_gridbox/assets/css/storage/app-3.css',
    'components/com_gridbox/assets/css/storage/post-3.css',
    'components/com_gridbox/assets/css/storage/style-10.css',
    'components/com_gridbox/assets/css/storage/style-11.css',
    'components/com_gridbox/assets/uploads/app-3/f.pdf',
    'components/com_gridbox/assets/uploads/comments/c.jpg',
    'components/com_gridbox/assets/uploads/reviews/r.png',
]);

$row  = ['id' => '5', 'title' => 'Zażółć „gęślą”', 'blob' => "\xff\xfe\x00bin", 'empty' => null];
$line = AppGuard::encodeRow('#__gridbox_pages', $row);
$back = json_decode($line, true);
$check('line names the table', $back['t'], '#__gridbox_pages');
$check('binary value kept apart', isset($back['r']['blob']['b64']), true);
$check('row comes back whole', AppGuard::decodeRow($back['r']), $row);
$check('plain row stays plain', json_decode(AppGuard::encodeRow('#__x', ['a' => 'b/c']), true)['r'], ['a' => 'b/c']);
$check('number from JSON as string', AppGuard::decodeRow(['n' => 7]), ['n' => '7']);

$check('own folder: copies, one being written and the guards', AppGuard::ownFolder(['.', '..', '.htaccess', 'index.html', 'web.config', 'app-7-sklep-20261209-101500-0123456789abcdef0123456789abcdef.jsonl.gz', 'app-7-sklep-20261209-101500-0123456789abcdef0123456789abcdef.jsonl.gz.part']), true);
$check('a folder of the site (images): not its own, no deny-all .htaccess put there', AppGuard::ownFolder(['.', '..', 'app-7-sklep-20261209-101500-0123456789abcdef0123456789abcdef.jsonl.gz', 'logo.png']), false);
$check('an empty folder: its own', AppGuard::ownFolder(['.', '..']), true);
echo $fail === 0 ? "\nALL PASS\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
