<?php

/*
 * Consent to cookies: the trackers of the rules wait as text/plain with their level (their <noscript>
 * pixel taken out), Google Tag Manager and the page's own scripts stay, scripts marked by hand or for
 * TermsFeed are left as they are; TermsFeed's window is taken out of merserwis.pl's real code; the
 * head script goes first in <head> with the nonce; the settings are read safely.
 */

define('_JEXEC', 1);
spl_autoload_register(function ($c) { if ($c === 'Joomla\\Registry\\Registry') { eval('namespace Joomla\\Registry; class Registry { public function __construct(private array $d = []) {} public function get($k, $def = null) { return $this->d[$k] ?? $def; } }'); } });
require __DIR__ . '/../plg_system_mertools/src/Tool/Speedup.php';
require __DIR__ . '/../plg_system_mertools/src/Tool/Consent.php';

use Joomla\Registry\Registry;
use Merserwis\Plugin\System\MerTools\Tool\Consent;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-66s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : "\n   got=" . var_export($got, true) . "\n   exp=" . var_export($exp, true));
};

$p = new Registry();
$check('off by default', Consent::enabled($p), false);
$check('all three levels by default', Consent::levels($p), ['functionality', 'tracking', 'targeting']);
$check('levels as saved, unknown ones dropped', Consent::levels(new Registry(['consent_levels' => ['targeting', 'tracking', 'x']])), ['tracking', 'targeting']);
$check('rules: default list read', Consent::rules($p)[0], ['targeting', 'connect.facebook.net']);
$check('rules: bad lines skipped, level lower-cased', Consent::rules(new Registry(['consent_scripts' => "Tracking:  clarity.ms \nnothing here\nads: x\n"])), [['tracking', 'clarity.ms']]);
$check('policy: an address from the root kept', Consent::policyUrl(new Registry(['consent_policy' => '/blog/regulamin/polityka-prywatnosci'])), '/blog/regulamin/polityka-prywatnosci');
$check('policy: javascript: refused', Consent::policyUrl(new Registry(['consent_policy' => 'javascript:alert(1)'])), '');
$check('policy: quote refused', Consent::policyUrl(new Registry(['consent_policy' => '/a"onmouseover=x'])), '');
$cfg = Consent::jsConfig(new Registry(['consent_accent' => 'red;}', 'consent_position' => 'top', 'consent_days' => 9999]), ['title' => 'T', 'text' => 'X']);
$check('accent: only a hex colour', $cfg['accent'], '');
$check('position: unknown -> centre', $cfg['pos'], 'center');
$check('days: at most 13 months', $cfg['days'], 395);
$check('texts: defaults of the language when empty', [$cfg['t']['title'], $cfg['t']['text']], ['T', 'X']);
$check('texts: own title', Consent::jsConfig(new Registry(['consent_title' => ' Ciasteczka ']), ['title' => 'T', 'text' => 'X'])['t']['title'], 'Ciasteczka');

// a head and body as on merserwis.pl (made-up IDs) (GTM and the pixel delayed by MerTools afterwards, TermsFeed's window)
$fb   = "<script>\n!function(f,b,e,v,n,t,s)\n{if(f.fbq)return;n=f.fbq=function(){};t.src=v}(window, document,'script',\n'https://connect.facebook.net/en_US/fbevents.js');\nfbq('init', '1000000000000001');\nfbq('track', 'PageView');\n</script>";
$gtm  = "<script>(function(w,d,s,l,i){j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;})(window,document,'script','dataLayer','GTM-TEST000');</script>";
$ns   = '<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=1000000000000001&amp;ev=PageView&amp;noscript=1"/></noscript>';
$tf   = "<!-- Cookie Consent by TermsFeed -->\n<script type=\"text/javascript\" src=\"/assets/js/cookie-consent.js\"\n  charset=\"UTF-8\"></script>\n"
    . "<script type=\"text/javascript\" charset=\"UTF-8\">\n  document.addEventListener('DOMContentLoaded', function () {\n    cookieconsent.run({\"notice_banner_type\": \"simple\"});\n  });\n</script>\n\n"
    . "<noscript>Free cookie consent management tool by TermsFeed</a></noscript>\n<!-- End Cookie Consent by TermsFeed -->";
$json = '<script type="application/json" class="joomla-script-options new">{"fbq(":1}</script>';
$hand = '<script type="text/plain" cookie-consent="tracking" src="https://static.hotjar.com/c/hotjar-1.js"></script>';
$own  = '<script src="/media/plg_system_mertools/js/mertools-consent.min.js" defer></script>';
$html = "<html><head><meta charset=\"utf-8\">$json$gtm</head><body><p>x</p>$fb$ns$hand$own$tf</body></html>";

$held = Consent::hold($html, Consent::rules($p));
$check('pixel held as targeting', substr_count($held, '<script type="text/plain" data-mertools-consent="targeting">'), 1);
$check('pixel code kept whole', str_contains($held, "fbq('track', 'PageView');\n</script>"), true);
$check('pixel <noscript> taken out', str_contains($held, 'facebook.com/tr'), false);
$heldGtm = str_replace('<script>', '<script type="text/plain" data-mertools-consent="tracking">', $gtm);
$check('GTM held until analytics are allowed (basic Consent Mode, 1.21.4)', str_contains($held, $heldGtm), true);
$check('without the rule GTM runs (advanced Consent Mode)', str_contains(Consent::hold($html, Consent::rules(new Registry(['consent_scripts' => "targeting: fbq("]))), $gtm), true);
$check('gtag.js held, its address hidden; the inline config stays', Consent::hold('<script async src="https://www.googletagmanager.com/gtag/js?id=G-TEST"></script><script>gtag(\'config\', \'G-TEST\');</script>', Consent::rules($p)),
    '<script type="text/plain" data-mertools-consent="tracking" async data-mertools-src="https://www.googletagmanager.com/gtag/js?id=G-TEST"></script><script>gtag(\'config\', \'G-TEST\');</script>');
$check('JSON options untouched', str_contains($held, $json), true);
$check('script marked for TermsFeed: its address hidden from Gridbox\'s joining', str_contains($held, '<script type="text/plain" cookie-consent="tracking" data-mertools-src="https://static.hotjar.com/c/hotjar-1.js"></script>'), true);
$check('a marked script that is not text/plain untouched', Consent::hold('<script cookie-consent="strictly-necessary" src="/a.js"></script>', []), '<script cookie-consent="strictly-necessary" src="/a.js"></script>');
$check('held twice: the same', Consent::hold($held, Consent::rules($p)), $held);
$check('a held local script: no src left for Gridbox', Consent::hold('<script src="/media/x/connect.facebook.net.js" defer></script>', Consent::rules($p)),
    '<script type="text/plain" data-mertools-consent="targeting" data-mertools-src="/media/x/connect.facebook.net.js" defer></script>');
$check('own script untouched', str_contains($held, $own), true);
$check('no rules: only the hand-marked address hidden', Consent::hold($html, []), str_replace($hand, '<script type="text/plain" cookie-consent="tracking" data-mertools-src="https://static.hotjar.com/c/hotjar-1.js"></script>', $html));
$typed = Consent::hold("<script type='text/javascript' src=\"https://connect.facebook.net/x.js\"></script>", Consent::rules($p));
$check('a typed script loses its type', $typed, '<script type="text/plain" data-mertools-consent="targeting" data-mertools-src="https://connect.facebook.net/x.js"></script>');

$clean = Consent::dropTermsFeed($held);
$check('TermsFeed loader gone', str_contains($clean, 'cookie-consent.js'), false);
$check('TermsFeed run() gone', str_contains($clean, 'cookieconsent.run'), false);
$check('TermsFeed noscript and comments gone', str_contains($clean, 'TermsFeed'), false);
$check('the rest of the page stays', str_contains($clean, '<p>x</p>') && str_contains($clean, $heldGtm) && str_contains($clean, $own), true);
$check('a script marked cookie-consent= stays', str_contains($clean, 'cookie-consent="tracking" data-mertools-src='), true);

$head = Consent::injectHead($clean, Consent::headScript($p), 'N0nce');
$check('head script first in <head>, with the nonce', str_starts_with(substr($head, strlen('<html><head>')), '<script nonce="N0nce" class="exclude-deffer" data-mertools-consent-head>'), true);
$check('head script before GTM', strpos($head, 'consent","default"') < strpos($head, 'googletagmanager'), true);
$check('no <head>: page unchanged', Consent::injectHead('<p>x</p>', 'x', ''), '<p>x</p>');
$check('head script held by nothing', Consent::hold($head, Consent::rules($p)) === $head, true);
$check('without Clarity no clarity stub', str_contains(Consent::headScript(new Registry(['consent_clarity' => 0])), 'clarity'), false);
$check('without TermsFeed its cookie not read', str_contains(Consent::headScript(new Registry(['consent_termsfeed' => 0])), 'cookie_consent'), false);

// the version of the consent (1.21.1): a choice of another version, or of none, no longer taken
$stored = function (Registry $p, string $cookies): ?string {
    preg_match('#m=k\.match\(/(.*?)/\);#', Consent::headScript($p), $r);
    return preg_match('#' . str_replace('#', '\\#', $r[1]) . '#', $cookies, $m) ? $m[1] . $m[2] . $m[3] : null;
};
$v = new Registry(['consent_version' => '2026-12']);
$check('version: kept as given', [Consent::version($v), Consent::jsConfig($v, ['title' => 'T', 'text' => 'X'])['version']], ['2026-12', '2026-12']);
$check('version: anything else than letters, digits, . - _ (or over 20) -> none', [Consent::version(new Registry(['consent_version' => '1/"x'])),
    Consent::version(new Registry(['consent_version' => str_repeat('1', 21)])), Consent::version($p)], ['', '', '']);
$check('version set: a choice of that version taken', $stored($v, 'a=1; mertools_consent=f1t0m1.1763000000.v2026-12; b=2'), '101');
$check('…a choice of no version (before) not taken', $stored($v, 'mertools_consent=f1t1m1.1763000000'), null);
$check('…a choice of another version not taken', $stored($v, 'mertools_consent=f1t1m1.1763000000.v2026-1'), null);
$check('…nor of a longer one', $stored($v, 'mertools_consent=f1t1m1.1763000000.v2026-123; x=1'), null);
$check('…the dot of a version not any character', $stored(new Registry(['consent_version' => '1.2']), 'mertools_consent=f1t1m1.1.v1x2'), null);
$check('…TermsFeed\'s choice not read', str_contains(Consent::headScript(new Registry(['consent_version' => '2', 'consent_termsfeed' => 1])), 'cookie_consent'), false);
$check('no version: choices of any version taken, as before', [$stored($p, 'mertools_consent=f0t1m0.1763000000'), $stored($p, 'mertools_consent=f0t1m0.1763000000.v7')], ['010', '010']);

// the button opening the settings again, YouTube without cookies (1.18.2)
$check('reopen: above the mode toggle by default', Consent::jsConfig($p, ['title' => 'T', 'text' => 'X'])['reopen'], 'toggle');
$check('reopen: in one button kept', Consent::jsConfig(new Registry(['consent_reopen' => 'merge']), ['title' => 'T', 'text' => 'X'])['reopen'], 'merge');
$check('reopen: a corner of its own kept (saved before 1.18.2)', Consent::jsConfig(new Registry(['consent_reopen' => 'left']), ['title' => 'T', 'text' => 'X'])['reopen'], 'left');
$check('reopen: unknown -> above the toggle', Consent::jsConfig(new Registry(['consent_reopen' => 'top']), ['title' => 'T', 'text' => 'X'])['reopen'], 'toggle');
$check('reopen: the look of the toggle by default, off when set', [Consent::jsConfig($p, ['title' => 'T', 'text' => 'X'])['look'],
    Consent::jsConfig(new Registry(['consent_reopen_look' => '0']), ['title' => 'T', 'text' => 'X'])['look']], [true, false]);
$check('youtube: on by default, off when set', [Consent::youtube($p), Consent::youtube(new Registry(['consent_youtube' => '0']))], [true, false]);
$check('youtube: the players hooked in the head script', str_contains(Consent::headScript($p), 'YTConfig.host=N') && str_contains(Consent::headScript($p), '"https://www.youtube-nocookie.com"'), true);
$check('youtube: off, no hook', str_contains(Consent::headScript(new Registry(['consent_youtube' => '0'])), 'YT'), false);
$check('youtube: the host test in the hook a regular expression of youtube.com', str_contains(Consent::headScript($p), '/youtube\.com/.test(o.host)'), true);
$yt = '<div><iframe src="https://www.youtube.com/embed/KCEh7dUO5l8?start=0&amp;showinfo=1" frameborder="0" allowfullscreen=""></iframe>'
    . "<IFRAME data-src='//youtube.com/embed/abc'></IFRAME><iframe src=\"https://player.vimeo.com/video/1\"></iframe>"
    . '<a href="https://www.youtube.com/embed/x">link</a><script>var u="https://www.youtube.com/embed/";</script></div>';
$check('youtube: the frames of the page from youtube-nocookie.com, links and scripts as they are', Consent::noCookieYoutube($yt),
    '<div><iframe src="https://www.youtube-nocookie.com/embed/KCEh7dUO5l8?start=0&amp;showinfo=1" frameborder="0" allowfullscreen=""></iframe>'
    . "<IFRAME data-src='https://www.youtube-nocookie.com/embed/abc'></IFRAME><iframe src=\"https://player.vimeo.com/video/1\"></iframe>"
    . '<a href="https://www.youtube.com/embed/x">link</a><script>var u="https://www.youtube.com/embed/";</script></div>');
$check('youtube: a ">" in a quoted value does not end the tag', Consent::noCookieYoutube('<iframe title="A > B" data-x=\'1>2\' src="https://www.youtube.com/embed/abc"></iframe>'),
    '<iframe title="A > B" data-x=\'1>2\' src="https://www.youtube-nocookie.com/embed/abc"></iframe>');
$check('youtube: twice the same', Consent::noCookieYoutube(Consent::noCookieYoutube($yt)), Consent::noCookieYoutube($yt));
$check('youtube: a page without YouTube untouched', Consent::noCookieYoutube('<p>x</p>'), '<p>x</p>');

// video backgrounds of YouTube and Vimeo after the consent to functional cookies (consent_video_bg)
$check('video background: on by default', Consent::videoBackground($p), true);
$check('video background: off when set', Consent::videoBackground(new Registry(['consent_video_bg' => '0'])), false);
$check('video background: not held when the window has no functional level', Consent::videoBackground(new Registry(['consent_levels' => ['tracking']])), false);
$check('frames: maps, calendars and Jotform by default, each off when set', [Consent::frames($p), Consent::frames(new Registry(['consent_maps' => '0', 'consent_jotform' => '0']))], [['map', 'calendar', 'jotform'], ['calendar']]);
$g  = '<script src="/templates/gridbox/js/gridbox.js?2.20.5"></script><p>x</p>';
$vb = Consent::holdVideoBackground($g, '#000', 'N1');
$check('video background: the wrap right after Gridbox\'s script, with the nonce',
    str_starts_with($vb, '<script src="/templates/gridbox/js/gridbox.js?2.20.5"></script><script nonce="N1">(function(w,d){function go(){var a=w.app;'), true);
$check('video background: waits for functionality, starts on mertools:consent', str_contains($vb, 'c&&c.functionality') && str_contains($vb, '"mertools:consent"'), true);
$check('video background: twice the same', Consent::holdVideoBackground($vb, '#000', 'N1'), $vb);
$check('video background: no Gridbox script, nothing', Consent::holdVideoBackground('<p>x</p>'), '<p>x</p>');
$check('video background: also after Gridbox\'s compressed scripts', str_contains(Consent::holdVideoBackground('<script src="/templates/gridbox/js/min/0d3b2c1a9f8e7d6c.min.js?2.20.5"></script>'), 'mtVideoConsent'), true);
$check('video background: a bad colour dropped', str_contains(Consent::holdVideoBackground($g, 'red;}</script>'), 'col="",'), true);
$v3 = Consent::holdVideoBackground('<script defer src="/media/templates/site/gridbox/js/gridbox.js?883f9e"></script>');
$check('video background G3: after the deferred gridbox.js, from DOMContentLoaded when app is not there yet',
    str_contains($v3, 'gridbox.js?883f9e"></script><script>(function(w,d){function go(){') && str_contains($v3, 'w.app?go():d.addEventListener("DOMContentLoaded",go)'), true);
$check('video background: a colour kept', str_contains(Consent::holdVideoBackground($g, '#1a1a1a'), 'col="#1a1a1a",'), true);

// a script of 3 MB (inline data of a page): the old (.*?) ran past PCRE's backtrack limit and the page came back empty
$huge = '<html><body><script>var d="' . str_repeat('x', 3000000) . '";</script><script src="https://cdn.cookie-script.com/cookie-consent.js"></script></body></html>';
$dropped = Consent::dropTermsFeed($huge);
$check('a script of 3 MB: the page kept, TermsFeed still taken out', str_contains($dropped, '</body>') && strlen($dropped) > 3000000 && !str_contains($dropped, 'cookie-consent.js'), true);

echo $fail ? "$fail FAILED\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
