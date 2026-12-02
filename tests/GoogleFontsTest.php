<?php

/**
 * Standalone test of GoogleFonts (no Joomla, no network: Google's answers are made up here).
 * Run: php tests/GoogleFontsTest.php
 */
define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/GoogleFonts.php';

use Merserwis\Plugin\System\MerTools\Tool\GoogleFonts;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-70s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : "\n   got=" . var_export($got, true) . "\n   exp=" . var_export($exp, true));
};

$root = sys_get_temp_dir() . '/mt-gfonts-' . getmypid();
@mkdir($root, 0777, true);
$dir  = $root . '/' . GoogleFonts::DIR;

$G     = 'https://fonts.gstatic.com/s/roboto/v51/';
$woff2 = "wOF2\0\1binary";
$sheet = "@font-face {\n  font-family: 'Roboto';\n  font-weight: 400;\n  font-display: swap;\n  src: url({$G}a-400.woff2) format('woff2');\n  unicode-range: U+0000-00FF;\n}\n"
    . "@font-face {\n  font-family: 'Roboto';\n  font-weight: 700;\n  src: url({$G}a-400.woff2) format('woff2');\n}\n"
    . "@font-face {\n  font-family: 'Open Sans';\n  font-weight: 300;\n  src: url(https://fonts.gstatic.com/s/opensans/v44/b.woff2) format('woff2');\n}\n";
$asked = [];
$web   = [];
$fetch = function (string $url, string $agent, int $timeout) use (&$asked, &$web): ?string {
    $asked[] = $url;

    return $web[$url] ?? null;
};
$href  = '//fonts.googleapis.com/css?family=Roboto:400,700%7COpen+Sans:300&amp;subset=latin,latin-ext&amp;display=swap';
$url   = 'https://fonts.googleapis.com/css?family=Roboto:400,700%7COpen+Sans:300&subset=latin,latin-ext&display=swap';
$page  = '<html><head><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' . "\n"
    . '<link rel="dns-prefetch" href="//fonts.googleapis.com">' . "\n"
    . '<link href="' . $href . '" rel="stylesheet"><link href="/a.css" rel="stylesheet"></head><body>x</body></html>';
$fonts = fn (float $deadline = INF, ?int $now = null, string $path = '') => new GoogleFonts($root, $path, $fetch, $deadline === INF ? microtime(true) + 30 : $deadline, $now);

$check('a page without Google Fonts: as it was, nothing asked', [$fonts()->page('<p>x</p>'), $asked], ['<p>x</p>', []]);

// ---------------------------------------------------------------- the first view: everything asked once, kept
$web = [$url => $sheet, $G . 'a-400.woff2' => $woff2, 'https://fonts.gstatic.com/s/opensans/v44/b.woff2' => $woff2 . '2'];
$out = $fonts()->page($page);
$key = substr(sha1($url), 0, 20);
$check('the link points at the kept copy, the rest of the tag kept', str_contains($out, '<link href="/media/mertools-fonts/' . $key . '.css" rel="stylesheet">'), true);
$check('no address of Google left on the page', preg_match('#fonts\.(googleapis|gstatic)#', $out), 0);
$check('other style sheets kept', str_contains($out, '<link href="/a.css" rel="stylesheet">'), true);
$check('Google asked for the sheet with &, not &amp;; a font shared by two faces once', $asked,
    [$url, $G . 'a-400.woff2', 'https://fonts.gstatic.com/s/opensans/v44/b.woff2']);
$css = (string) @file_get_contents($dir . '/' . $key . '.css');
$n1  = substr(sha1($G . 'a-400.woff2'), 0, 20) . '.woff2';
$check('the kept sheet: the fonts by their kept names, the rest as Google gave it',
    [substr_count($css, 'url(' . $n1 . ')'), str_contains($css, 'gstatic'), str_contains($css, "font-display: swap;\n  src: url(")], [2, false, true]);
$check('the font files kept as they came', [file_get_contents($dir . '/' . $n1), count(glob($dir . '/*.woff2'))], [$woff2, 2]);
$check('Apache told the type of WOFF2', str_contains((string) @file_get_contents($dir . '/.htaccess'), 'AddType font/woff2 .woff2'), true);
$check('nothing half written left', glob($dir . '/*.tmp'), []);

$asked = [];
$web   = [];
$check('the next view: the kept copy, Google not asked', [$fonts()->page($page) === $out, $asked], [true, []]);
$check('a site in a folder: its path before media',
    str_contains($fonts(INF, null, '/sub')->page($page), 'href="/sub/media/mertools-fonts/' . $key . '.css"'), true);
$check('the link moved to the end by Gridbox\'s deferred loading (preload as style) too',
    $fonts()->page('<body>x<link href="' . $href . '" rel="preload" as="style"></body>'), '<body>x<link href="/media/mertools-fonts/' . $key . '.css" rel="preload" as="style"></body>');

// ---------------------------------------------------------------- Google not reached: the page as it was, tried again after an hour
$other = str_replace('Roboto:400,700', 'Lato:400', $page);
$ourl  = str_replace('Roboto:400,700', 'Lato:400', $url);
$now   = time();
$out2  = $fonts(INF, $now)->page($other);
$check('no answer: the page exactly as it was (link and the hints to connect)', $out2, $other);
$check('…the failure noted, the page may be kept (not pending)', [$fonts(INF, $now)->pending, is_file($dir . '/' . substr(sha1($ourl), 0, 20) . '.failed')], [false, true]);
$asked = [];
$fonts(INF, $now + 600)->page($other);
$check('…not asked again within the hour', $asked, []);
$web = [$ourl => str_replace(['Roboto', 'a-400'], ['Lato', 'lato'], $sheet), $G . 'lato.woff2' => $woff2, 'https://fonts.gstatic.com/s/opensans/v44/b.woff2' => $woff2 . '2'];
$check('…asked after the hour, then kept', str_contains($fonts(INF, $now + GoogleFonts::RETRY + 1)->page($other), '/media/mertools-fonts/'), true);
$check('…the note of the failure gone', is_file($dir . '/' . substr(sha1($ourl), 0, 20) . '.failed'), false);

// ---------------------------------------------------------------- answers not taken
$bad = function (string $label, string $sheet, array $files = []) use (&$web, $fonts, $check, $G) {
    static $n = 0;
    $n++;
    $u   = 'https://fonts.googleapis.com/css?family=Bad' . $n;
    $web = [$u => $sheet] + $files;
    $p   = '<link href="' . $u . '" rel="stylesheet">';
    $check($label, $fonts()->page($p), $p);
};
$bad('a sheet with an address of another server: not kept', "@font-face { src: url({$G}x.woff2); }\n@font-face { src: url(https://evil.example/x.woff2); }", [$G . 'x.woff2' => $woff2]);
$bad('a sheet with an @import: not kept', "@import url({$G}x.css);\n@font-face { src: url({$G}x.woff2); }", [$G . 'x.woff2' => $woff2]);
$bad('a sheet without fonts (an error page): not kept', '<html>Error 400</html>');
$bad('a "font" that is not one: not kept', "@font-face { src: url({$G}y.woff2); }", [$G . 'y.woff2' => '<?php echo 1;']);
$bad('a font of a type not served (svg): not kept', "@font-face { src: url({$G}y.svg); }", [$G . 'y.svg' => '<svg/>']);
$bad('a path going up (..): not kept', "@font-face { src: url({$G}../../x.woff2); }", [$G . '../../x.woff2' => $woff2]);
$check('…no file other than fonts, sheets, failure notes and .htaccess written',
    array_values(array_filter(scandir($dir), fn ($f) => !preg_match('#^(\.|\.\.|\.htaccess|[0-9a-f]{20}\.(css|woff2|failed|lock))$#', $f))), []);
$check('an address that only looks like Google\'s left alone', $fonts()->page('<link href="https://fonts.googleapis.com.evil.example/css?family=X" rel="stylesheet">'),
    '<link href="https://fonts.googleapis.com.evil.example/css?family=X" rel="stylesheet">');

// ---------------------------------------------------------------- out of time: the page as it was, what was kept stays, the next view goes on
$turl  = 'https://fonts.googleapis.com/css?family=Slow';
$web   = [$turl => "@font-face { src: url({$G}s1.woff2); }\n@font-face { src: url({$G}s2.woff2); }", $G . 's1.woff2' => $woff2, $G . 's2.woff2' => $woff2];
$p     = '<link href="' . $turl . '" rel="stylesheet">';
$slow  = function (string $url, string $agent, int $timeout) use (&$web, &$asked): ?string {
    $asked[] = $url;
    usleep(1100000);

    return $web[$url] ?? null;
};
$asked = [];
$late = new GoogleFonts($root, '', $slow, microtime(true) + 2.5);
$check('out of time: the page as it was, not to be kept (pending)', [$late->page($p), $late->pending], [$p, true]);
$tkey = substr(sha1($turl), 0, 20);
$check('…no failure noted, the first font kept', [is_file($dir . "/$tkey.failed"), is_file($dir . '/' . substr(sha1($G . 's1.woff2'), 0, 20) . '.woff2'), count($asked)], [false, true, 2]);
$asked = [];
$check('…the next view finishes it (only the missing font asked)', [str_contains($fonts()->page($p), "/media/mertools-fonts/$tkey.css"), $asked], [true, [$turl, $G . 's2.woff2']]);

// ---------------------------------------------------------------- another request downloading the set: not asked twice
$lurl = 'https://fonts.googleapis.com/css?family=Busy';
$web  = [$lurl => "@font-face { src: url({$G}busy.woff2); }", $G . 'busy.woff2' => $woff2];
$p    = '<link href="' . $lurl . '" rel="stylesheet">';
$held = fopen($dir . '/' . substr(sha1($lurl), 0, 20) . '.lock', 'c');
flock($held, LOCK_EX);
$asked = [];
$busy  = $fonts();
$check('the set being downloaded by another request: the page as it was, Google not asked, pending', [$busy->page($p), $asked, $busy->pending], [$p, [], true]);
flock($held, LOCK_UN);
fclose($held);
$free = $fonts();
$check('…once it is done: the kept copy, not pending', [str_contains($free->page($p), '/media/mertools-fonts/'), $free->pending], [true, false]);
$asked = [];
$check('…and only once: the next view asks nothing', [str_contains($fonts()->page($p), '/media/mertools-fonts/'), $asked], [true, []]);

// ---------------------------------------------------------------- the agent: a browser that reads WOFF2
$seen = '';
(new GoogleFonts($root, '', function (string $u, string $agent) use (&$seen) { $seen = $agent; return null; }, microtime(true) + 9))->local('https://fonts.googleapis.com/css2?family=Agent');
$check('Google asked as a current Chrome (else it gives TTF)', str_contains($seen, 'Chrome/'), true);

exec('rm -rf ' . escapeshellarg($root));
echo $fail ? "$fail FAILED\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
