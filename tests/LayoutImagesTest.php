<?php

define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/LayoutImages.php';

use Merserwis\Plugin\System\MerTools\Tool\LayoutImages;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-62s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : "\n   got=" . var_export($got, true) . "\n   exp=" . var_export($exp, true));
};

$check('path: under images', LayoutImages::path('/images/blog/a%20b.jpg'), 'images/blog/a b.jpg');
$check('path: outside images', LayoutImages::path('templates/x.jpg'), null);
$check('path: ..', LayoutImages::path('images/../configuration.php.jpg'), null);
$check('path: php', LayoutImages::path('images/x.php'), null);
$check('path: svg', LayoutImages::path('images/x.svg'), null);

$root = sys_get_temp_dir() . '/mt-layout-' . getmypid();
mkdir($root . '/images', 0755, true);
// two 1×1 PNGs, red and green
$a = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
$b = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNg+M8AAAICAQB7CYF4AAAAAElFTkSuQmCC');
$check('save: written at its path', LayoutImages::save($root, 'images/x/p.png', $a), 'images/x/p.png');
$check('save: the same file reused', LayoutImages::save($root, 'images/x/p.png', $a), 'images/x/p.png');
$check('save: another file next to it', LayoutImages::save($root, 'images/x/p.png', $b), 'images/x/p-1.png');
$check('save: kept the first', md5_file($root . '/images/x/p.png'), md5($a));
$check('save: not a picture', LayoutImages::save($root, 'images/x/q.png', '<?php echo 1;'), null);
$check('save: bytes of another type', LayoutImages::save($root, 'images/x/q.jpg', $a), null);
$check('save: nothing written for them', is_file($root . '/images/x/q.png') || is_file($root . '/images/x/q.jpg'), false);
// a link in images/ to a folder elsewhere: nothing written through it, no folder made there
$elsewhere = $root . '-elsewhere';
mkdir($elsewhere);
symlink($elsewhere, $root . '/images/archive');
$check('link out of images: refused', LayoutImages::save($root, 'images/archive/a.png', $a), null);
$check('link out of images: no folder made there', LayoutImages::save($root, 'images/archive/new/a.png', $a) === null && !is_dir($elsewhere . '/new'), true);
$check('link out of images: nothing written', glob($elsewhere . '/*'), []);
exec('rm -rf ' . escapeshellarg($root) . ' ' . escapeshellarg($elsewhere));

echo $fail ? "$fail FAILED\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
