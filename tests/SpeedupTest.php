<?php

/**
 * Standalone test of Speedup and ImageSize::pathOf (no Joomla needed).
 * Run: php tests/SpeedupTest.php
 */
define('_JEXEC', 1);
require __DIR__ . '/../plg_system_mertools/src/Tool/Speedup.php';
require __DIR__ . '/../plg_system_mertools/src/Tool/ImageSize.php';
require __DIR__ . '/../plg_system_mertools/src/Tool/PostRows.php';
require __DIR__ . '/../plg_system_mertools/src/Tool/VimeoThumbs.php';

use Merserwis\Plugin\System\MerTools\Tool\ImageSize;
use Merserwis\Plugin\System\MerTools\Tool\Speedup;
use Merserwis\Plugin\System\MerTools\Tool\PostRows;
use Merserwis\Plugin\System\MerTools\Tool\VimeoThumbs;

$fail = 0;
$check = function (string $label, $got, $exp) use (&$fail) {
    $ok = $got === $exp;
    $fail += $ok ? 0 : 1;
    printf("%s %-60s %s\n", $ok ? 'OK ' : 'FAIL', $label, $ok ? '' : "\n   got=" . var_export($got, true) . "\n   exp=" . var_export($exp, true));
};
$has = fn (string $h, string $needle) => str_contains($h, $needle);

$site = 'https://www.merserwis.pl';
$ph   = 'https://www.merserwis.pl/components/com_gridbox/assets/images/default-lazy-load.webp';
$size = fn (string $url) => str_contains($url, 'logo') ? [240, 60] : (str_contains($url, 'known') ? [800, 600] : null);

// ---------------------------------------------------------------- images
$html = '<body><header class="header"><img src="' . $ph . '" alt="Merserwis logo" width="100" height="100" data-gridbox-lazyload-src="https://www.merserwis.pl/images/logo.png" class="lazy-load-image"></header>'
    . '<div><img src="' . $ph . '" alt="" width="100" height="100" data-gridbox-lazyload-src="/images/known.jpg" class="lazy-load-image foo">'
    . '<img src="' . $ph . '" alt="x" width="100" height="100" data-gridbox-lazyload-src="/images/mystery.jpg" class="lazy-load-image">'
    . '<img height="1" width="1" style="display:none" src="' . $ph . '" data-gridbox-lazyload-src="https://www.facebook.com/tr?id=1&amp;ev=PageView">'
    . '<img src="' . $ph . '" width="100" height="100" data-gridbox-lazyload-src="https://cdn.example.com/a.jpg" class="lazy-load-image"></div></body>';
$out = Speedup::images($html, $site, $size);
$check('logo in header: eager, real src, Gridbox size kept, proportions', $has($out, '<img decoding="async" loading="eager" style="aspect-ratio:240/60" src="https://www.merserwis.pl/images/logo.png" alt="Merserwis logo" width="100" height="100">'), true);
$check('logo: no lazy class left (class attribute gone)', $has($out, 'logo.png" alt="Merserwis logo" title') || !preg_match('#logo\.png"[^>]*lazy-load-image#', $out), true);
$check('below the header: lazy, proportions, other classes kept', $has($out, '<img decoding="async" loading="lazy" style="aspect-ratio:800/600" src="/images/known.jpg" alt="" width="100" height="100" class="foo">'), true);
$check('unknown size: Gridbox size kept, no proportions', $has($out, '<img decoding="async" loading="lazy" src="/images/mystery.jpg" alt="x" width="100" height="100">'), true);
$check('existing style kept, proportions added', $has(Speedup::images('<img src="' . $ph . '" style="border:0" width="100" height="100" data-gridbox-lazyload-src="/images/known.jpg">', $site, $size), 'style="border:0;aspect-ratio:800/600"'), true);
$check('empty style filled', $has(Speedup::images('<img src="' . $ph . '" style="" data-gridbox-lazyload-src="/images/known.jpg">', $site, $size), 'style="aspect-ratio:800/600"'), true);
$check('tracking pixel untouched', $has($out, '<img height="1" width="1" style="display:none" src="' . $ph . '" data-gridbox-lazyload-src="https://www.facebook.com/tr?id=1&amp;ev=PageView">'), true);
$check('other site untouched', $has($out, 'data-gridbox-lazyload-src="https://cdn.example.com/a.jpg" class="lazy-load-image"'), true);
$check('no placeholder left for local images', substr_count($out, 'src="' . $ph . '"'), 2);
$check('Gridbox 100x100 kept everywhere', substr_count($out, 'width="100" height="100"'), 4);
$check('images: idempotent', Speedup::images($out, $site, $size), $out);
$hdr = '<header><img src="P" width="100" height="100" data-gridbox-lazyload-src="/a.jpg" class="lazy-load-image"><img src="P" width="100" height="100" data-gridbox-lazyload-src="/b.jpg" class="lazy-load-image">'
    . '<img src="P" width="100" height="100" data-gridbox-lazyload-src="/menu-promo.jpg" class="lazy-load-image"></header>';
$ho  = Speedup::images($hdr, $site, $size);
$check('header: first two at once', substr_count($ho, 'loading="eager"'), 2);
$check('header: menu pictures left to Gridbox', $has($ho, '<img src="P" width="100" height="100" data-gridbox-lazyload-src="/menu-promo.jpg" class="lazy-load-image">'), true);
$check('srcset carried over', $has(Speedup::images('<img src="' . $ph . '" data-gridbox-lazyload-src="/a.jpg" data-gridbox-lazyload-srcset="/a.jpg 1x, /a2.jpg 2x">', $site, $size), 'srcset="/a.jpg 1x, /a2.jpg 2x"'), true);

// ---------------------------------------------------------------- 0.0.29: plain images, first section, copies, GIF
$dimsOf = fn (string $u) => str_contains($u, 'hero') ? [770, 744] : (str_contains($u, 'logo') ? [240, 60] : (str_contains($u, 'photo') ? [1200, 705] : null));
$copies = function (string $u) {
    if (str_contains($u, 'hero.gif')) {
        return ['frame' => '/media/mertools-img/ab/x-hero-f-480.webp 480w, /media/mertools-img/ab/x-hero-f-770.webp 770w', 'anim' => '/images/hero.webp'];
    }
    return str_contains($u, 'photo') ? ['srcset' => '/media/mertools-img/cd/y-photo-480.webp 480w, /media/mertools-img/cd/y-photo-1200.webp 1200w'] : null;
};
$page = '<html><head><link rel="stylesheet" href="/templates/gridbox/library/icons/fontawesome/fontawesome.css"><link rel="stylesheet" href="/templates/gridbox/css/gridbox.css"></head><body>'
    . '<header class="header"><div class="ba-section row-fluid" id="h"><img src="https://www.merserwis.pl/images/logo.svg" alt="" width="100" height="100"></div></header>'
    . '<div class="ba-section row-fluid" id="s1"><div class="ba-grid-column-wrapper ba-col-6 ba-sm-la-12"><img src="https://www.merserwis.pl/images/hero.gif" alt="" width="100" height="100"></div>'
    . '<div class="ba-grid-column-wrapper ba-col-6"><img src="/images/photo-a.jpg" alt="" width="100" height="100"></div></div>'
    . '<div class="ba-section row-fluid" id="s2"><div class="ba-grid-column-wrapper ba-col-12"><img src="/images/photo-b.jpg" alt="" width="100" height="100"><img src="https://cdn.example.com/x.jpg"></div></div>'
    . '</body></html>';
$po = Speedup::images($page, $site, $dimsOf, $copies, true, true);
$check('plain: first section picture not lazy', (bool) preg_match('#<img[^>]*hero\.gif[^>]*>#', $po, $hm) && !str_contains($hm[0], 'loading="lazy"'), true);
$check('plain: GIF at the top shows its first frame (srcset of frames)', str_contains($hm[0] ?? '', 'srcset="/media/mertools-img/ab/x-hero-f-480.webp 480w, /media/mertools-img/ab/x-hero-f-770.webp 770w"'), true);
$check('plain: GIF animation address kept for later', str_contains($hm[0] ?? '', 'data-mt-anim="/images/hero.webp"'), true);
$check('plain: GIF at the top fetched first', str_contains($hm[0] ?? '', 'fetchpriority="high"'), true);
$check('plain: GIF proportions', str_contains($hm[0] ?? '', 'style="aspect-ratio:770/744"'), true);
$check('plain: GIF sizes = its own width (or the screen when narrower)', str_contains($hm[0] ?? '', 'sizes="(max-width: 770px) 100vw, 770px"'), true);
$check('plain: only one fetchpriority', substr_count($po, 'fetchpriority="high"'), 1);
$check('plain: animation script added once', substr_count($po, 'img[data-mt-anim]'), 1);
preg_match('#<img[^>]*photo-a\.jpg[^>]*>#', $po, $am);
$check('plain: second picture of the first section not lazy, copies offered', !str_contains($am[0], 'loading=') && str_contains($am[0], 'srcset="/media/mertools-img/cd/y-photo-480.webp 480w'), true);
$check('plain: eager sizes = own width', str_contains($am[0], 'sizes="(max-width: 1200px) 100vw, 1200px"'), true);
preg_match('#<img[^>]*photo-b\.jpg[^>]*>#', $po, $bm);
$check('plain: further down lazy + async', str_contains($bm[0], 'loading="lazy"') && str_contains($bm[0], 'decoding="async"'), true);
$check('plain: lazy sizes never auto (a picture without CSS width would get 300 px)', str_contains($bm[0], 'sizes="(max-width: 1200px) 100vw, 1200px"') && !str_contains($po, 'auto,'), true);
$check('plain: logo in header gets proportions, not lazy, no priority', str_contains($po, '<img style="aspect-ratio:240/60" src="https://www.merserwis.pl/images/logo.svg" alt="" width="100" height="100">'), true);
$check('plain: other site untouched', str_contains($po, '<img src="https://cdn.example.com/x.jpg">'), true);
$check('plain: idempotent', Speedup::images($po, $site, $dimsOf, $copies, true, true), $po);
$check('plain off: plain images untouched', Speedup::images($page, $site, $dimsOf, $copies, false, true), $page);
// Gridbox 3 (setLazyLoad): loading="lazy" on every picture; those at the top load at once, the rest stay lazy
$g3 = '<body><header class="header"><div class="ba-section" id="h"><img src="https://www.merserwis.pl/images/logo.svg" alt="" loading="lazy"></div></header>'
    . '<div class="ba-section" id="s1"><img src="/images/photo-a.jpg" alt="" loading="lazy"></div><div class="ba-section" id="s2"><img src="/images/photo-b.jpg" alt="" loading="lazy"></div></body>';
$g3o = Speedup::images($g3, $site, $dimsOf, null, true);
$check('G3: logo and first section eager, below stays lazy', [substr_count($g3o, 'loading="eager"'), (bool) preg_match('#<img[^>]*photo-b\.jpg[^>]*loading="lazy"|<img[^>]*loading="lazy"[^>]*photo-b\.jpg#', $g3o), substr_count($g3o, 'loading=')], [2, true, 3]);
$noGif = Speedup::images($page, $site, $dimsOf, $copies, true, false);
$check('gif off: no frame, no script', !str_contains($noGif, 'data-mt-anim') && !str_contains($noGif, 'img[data-mt-anim]'), true);
$check('existing fetchpriority on the page: none added', substr_count(Speedup::images(str_replace('<head>', '<head><link rel="preload" as="image" href="/p.jpg" fetchpriority="high">', $page), $site, $dimsOf, $copies, true, true), 'fetchpriority="high"'), 1);
$many = '<header></header><div class="ba-section" id="a">' . str_repeat('<img src="/images/photo-z.jpg" width="100" height="100">', 6) . '</div><div class="ba-section" id="b"></div>';
$check('first section: at most ZONE_EAGER at once', substr_count(Speedup::images($many, $site, $dimsOf, null, true), 'loading="lazy"'), 2);
$real = '<header></header><div class="ba-wrapper"><div class="ba-section row-fluid" id="a"><div class="ba-overlay"></div><div class="ba-section-items"><img src="/x.jpg"></div></div></div>'
    . '<div class="ba-wrapper"><div class="ba-section row-fluid" id="b"><div class="ba-section-items"></div></div></div>';
$check('first section: inner ba-section-items is not a section', Speedup::firstSectionEnd($real, 17), strpos($real, '<div class="ba-section row-fluid" id="b"'));
$check('first section: class not first in the list', Speedup::firstSectionEnd('<header></header><div class="x ba-section"></div><div class="y ba-section"></div>', 17), 49);
$check('no sections: nothing counts as first section', Speedup::firstSectionEnd('<header></header><div>x</div>', 17), 0);
$check('one section: all of it', Speedup::firstSectionEnd('<header></header><div class="ba-section">x</div>', 17), 48);
$check('sizes: picture of a blog/store list = a grid cell, at most 400 px', Speedup::sizes('<div class="ba-grid-column-wrapper ba-col-12"><div class="ba-blog-post-image"><a href="/p">', 90, 960), '(max-width: 400px) 100vw, 400px');
$check('sizes: small list picture keeps its width', Speedup::sizes('<div class="ba-blog-post-image"><a href="/p">', 46, 300), '(max-width: 300px) 100vw, 300px');
$check('sizes G3: picture of a content list (img.ba-content-image) at most 400 px', Speedup::sizes('<div class="ba-content-image-wrapper"><a href="/p"><div class="ba-overlay"></div><img class="ba-content-image ba-border" src="/a.jpg" alt="A">', 81, 960), '(max-width: 400px) 100vw, 400px');
$check('sizes: unknown width = no copies', Speedup::sizes('<div>', 5, 0), null);
$check('sizes: after a list picture, own width again', Speedup::sizes('<div class="ba-col-12"><div class="ba-blog-post-image"><a href="/p"><img></a></div></div><div class="x">', 104, 602), '(max-width: 602px) 100vw, 602px');
$check('srcset escaped', str_contains(Speedup::images('<header></header><div class="ba-section"></div><div class="ba-section"><img src="/images/photo-q.jpg"></div>', $site, $dimsOf,
    fn ($u) => ['srcset' => '/a b.webp 480w"x'], true), 'srcset="/a b.webp 480w&quot;x"'), true);
// 1.14.0: the newer formats in a <picture> (JPEG XL, AVIF first; the <img> keeps WebP and the original)
$fmt = fn ($u) => ['srcset' => '/m/p-480.webp 480w, /m/p-800.webp 800w', 'sources' => ['image/jxl' => '/m/p-480.jxl 480w, /m/p-800.jxl 800w', 'image/avif' => '/m/p-480.avif 480w, /m/p-800.avif 800w']];
$pageOf = fn (string $body) => '<header></header><div class="ba-section"></div><div class="ba-section">' . $body . '</div>';
$pic = Speedup::images($pageOf('<img src="/images/known.jpg" alt="a">'), $site, $size, $fmt, true);
$check('picture: sources in order, then the img with WebP', $has($pic, '<picture style="display:contents"><source type="image/jxl" srcset="/m/p-480.jxl 480w, /m/p-800.jxl 800w" sizes="(max-width: 800px) 100vw, 800px">'
    . '<source type="image/avif" srcset="/m/p-480.avif 480w, /m/p-800.avif 800w" sizes="(max-width: 800px) 100vw, 800px"><img style="aspect-ratio:800/600" src="/images/known.jpg" alt="a" loading="lazy"'), true);
$check('…the img keeps its WebP srcset, the picture closed after it', (bool) preg_match('#<img [^>]*srcset="/m/p-480\.webp 480w, /m/p-800\.webp 800w"[^>]*></picture>#', $pic), true);
$check('picture: idempotent', Speedup::images($pic, $site, $size, $fmt, true), $pic);
$top = Speedup::images('<header></header><div class="ba-section"><img src="/images/known.jpg" alt="t"></div><div class="ba-section"></div>', $site, $size, $fmt, true);
$check('picture: the largest picture at the top fetched first — on the img, the picture closed', (bool) preg_match('#<img [^>]*fetchpriority="high"[^>]*></picture>#', $top) && !str_contains($top, '</picture '), true);
$check('picture: not for a picture whose parent is a link (Gridbox lightbox)', $has(Speedup::images($pageOf('<a href="/x"> <img src="/images/known.jpg"></a>'), $site, $size, $fmt, true), '<picture'), false);
$check('…but for one in a link with more inside', $has(Speedup::images($pageOf('<a href="/x"><div class="ba-image-wrapper"><img src="/images/known.jpg"></div></a>'), $site, $size, $fmt, true), '<picture'), true);
$check('picture: not inside a <picture> already', substr_count(Speedup::images($pageOf('<picture><source srcset="/x.webp"><img src="/images/known.jpg"></picture>'), $site, $size, $fmt, true), '<picture'), 1);
$long = '<picture><source media="(max-width:600px)" srcset="data:image/webp;base64,' . str_repeat('A', 9000) . '"><img src="/images/known.jpg"></picture>';
$check('picture: not inside a <picture> whose sources are longer than any window (a data: address)', substr_count(Speedup::images($pageOf($long), $site, $size, $fmt, true), '<picture'), 1);
$check('…nor in a long <noscript>', $has(Speedup::images($pageOf('<noscript>' . str_repeat('x', 9000) . '<img src="/images/known.jpg"></noscript>'), $site, $size, $fmt, true), '<picture style'), false);
$check('…but after a <picture> that is closed', substr_count(Speedup::images($pageOf($long . '<p>' . str_repeat('y', 5000) . '</p><img src="/images/known.jpg">'), $site, $size, $fmt, true), '<picture style="display:contents">'), 1);
$check('enclosures: an open <picture> runs to the end', Speedup::enclosures('<p><picture><img></p>'), [[3, 21]]);
$asked = [];
$spy   = function (string $u, bool $newer = true) use (&$asked, $fmt) { $asked[] = basename($u) . ':' . ($newer ? 'newer' : 'webp'); return $fmt($u); };
Speedup::images($pageOf('<img src="/images/known.jpg"><a href="/x"><img src="/images/known-link.jpg"></a>'), $site, $size, $spy, true);
Speedup::backgrounds('<div style="background-image: url(/images/slide.jpg)"></div>', $site, $spy);
$check('only a picture that can be in a <picture> asks for the newer formats (not a link, not a background)', $asked, ['known.jpg:newer', 'known-link.jpg:webp', 'slide.jpg:webp']);
$check('picture: not in a <noscript>', $has(Speedup::images($pageOf('<noscript><img src="/images/known.jpg"></noscript>'), $site, $size, $fmt, true), '<picture'), false);
$check('picture: not for the before/after slider (img + img)', $has(Speedup::images($pageOf('<div class="ba-before-after-wrapper"><img class="ba-before-img" src="/images/known.jpg"><img class="ba-after-img" src="/images/known.jpg"></div>'), $site, $size, $fmt, true), '<picture'), false);
$check('picture: none without newer formats (WebP only, as before)', $has(Speedup::images($pageOf('<img src="/images/known.jpg">'), $site, $size, fn ($u) => ['srcset' => '/m/p-480.webp 480w'], true), '<picture'), false);
$check('picture: a source escaped', $has(Speedup::picture('<img src="/a.jpg">', ['image/avif' => '/a b.avif 480w"x'], '100vw'), 'srcset="/a b.avif 480w&quot;x"'), true);
$ic = Speedup::iconStyles($page);
$check('icons: icon style sheet loads alongside', str_contains($ic, '<link rel="stylesheet" href="/templates/gridbox/library/icons/fontawesome/fontawesome.css" media="print" onload="this.media=\'all\'"><noscript><link rel="stylesheet" href="/templates/gridbox/library/icons/fontawesome/fontawesome.css"></noscript>'), true);
$check('icons: other style sheets unchanged', str_contains($ic, '<link rel="stylesheet" href="/templates/gridbox/css/gridbox.css">'), true);
$check('icons: idempotent', Speedup::iconStyles($ic), $ic);
$check('icons: body links untouched', Speedup::iconStyles('<body><link rel="stylesheet" href="/x/fontawesome.css"></body>'), '<body><link rel="stylesheet" href="/x/fontawesome.css"></body>');

// ---------------------------------------------------------------- 0.0.29: background pictures
$bgCopies = fn (string $u) => str_contains($u, 'slide') ? ['srcset' => '/m/s-480.webp 480w, /m/s-768.webp 768w, /m/s-1080.webp 1080w, /m/s-1500.webp 1500w'] : null;
$bg = '<html><head></head><body><div class="ba-slideshow-img" data-src="https://www.merserwis.pl/images/slide.jpg" style="background-image: url(https://www.merserwis.pl/images/slide.jpg);"></div>'
    . '<div class="x" style="background-image: url(&quot;/images/other.jpg&quot;)"></div><div style="background-image: url(https://cdn.example.com/slide.jpg)"></div></body></html>';
$bo = Speedup::backgrounds($bg, $site, $bgCopies);
$vars = [];
$bo = Speedup::backgrounds($bg, $site, $bgCopies, $vars);
$check('bg: style gets the full-width copy, marker at the end', str_contains($bo, '<div class="ba-slideshow-img" data-src="/m/s-1500.webp" style="background-image: url(/m/s-1500.webp);" data-mt-bg="1">'), true);
$check('bg: variants for a preload', $vars, ['/m/s-1500.webp' => [768 => '/m/s-768.webp', 480 => '/m/s-480.webp']]);
$pl = Speedup::preloadImage('<title>T</title>', '/m/s-1500.webp', $vars['/m/s-1500.webp']);
$check('bg: preload per screen', $pl, '<title>T</title><link rel="preload" as="image" href="/m/s-1500.webp" media="(min-width:769px)" fetchpriority="high"><link rel="preload" as="image" href="/m/s-768.webp" media="(min-width:481px) and (max-width:768px)" fetchpriority="high"><link rel="preload" as="image" href="/m/s-480.webp" media="(max-width:480px)" fetchpriority="high">');
$mp = '<title>T</title></head><body><div class="slideshow-content lazy-load-image"> <li class="item active"><div class="ba-slideshow-img" data-src="/images/slide.jpg" style="background-image: url(/images/slide.jpg);"></div></li>';
[$mpo, $mph] = Speedup::mainPhoto(Speedup::backgrounds($mp, $site, $bgCopies));
$check('bg + main photo: main photo still found, now the copy', $mph, '/m/s-1500.webp');
$check('bg: phone rules', str_contains($bo, '<style id="mertools-bg">@media (max-width:768px){[data-mt-bg="1"]{background-image:url("/m/s-768.webp")!important}}@media (max-width:480px){[data-mt-bg="1"]{background-image:url("/m/s-480.webp")!important}}</style></head>'), true);
$check('bg: without copies unchanged', str_contains($bo, '<div class="x" style="background-image: url(&quot;/images/other.jpg&quot;)"></div>'), true);
$check('bg: other site unchanged', str_contains($bo, '<div style="background-image: url(https://cdn.example.com/slide.jpg)"></div>'), true);
$check('bg: idempotent', Speedup::backgrounds($bo, $site, $bgCopies), $bo);
$check('bg: nothing to do = same page', Speedup::backgrounds('<head></head><div style="color:red"></div>', $site, $bgCopies), '<head></head><div style="color:red"></div>');
$check('bg: quoted url', str_contains(Speedup::backgrounds('<head></head><div style="background-image: url(\'/images/slide.png\')"></div>', $site, $bgCopies), "url('/m/s-1500.webp')"), true);

// ---------------------------------------------------------------- 0.0.30: popups after the first interaction
$pg = '<body><div class="ba-lightbox-backdrop" data-id="item-1"></div><script src="/templates/gridbox/js/gridbox.js?2.20.4.0" nonce="x"></script><script src="/other.js"></script></body>';
$po2 = Speedup::delayPopups($pg);
$check('popups: wrapper right after gridbox.js', str_contains($po2, 'gridbox.js?2.20.4.0" nonce="x"></script><script>(function(w){function hook(){var o=w.initLightbox;'), true);
$check('popups: only time-delay, not cookies', str_contains($po2, 'it.type!=="cookies"&&it.trigger&&it.trigger.type==="time-delay"'), true);
$check('popups: idempotent', Speedup::delayPopups($po2), $po2);
$check('popups: page without popups unchanged', Speedup::delayPopups('<script src="/templates/gridbox/js/gridbox.js"></script>'), '<script src="/templates/gridbox/js/gridbox.js"></script>');
$check('popups: without gridbox.js unchanged', Speedup::delayPopups('<div class="ba-lightbox-backdrop"></div>'), '<div class="ba-lightbox-backdrop"></div>');
// Gridbox 3: the backdrop is ba-modal-backdrop, gridbox.js is deferred (the wrapper waits for DOMContentLoaded when initLightbox is not there yet)
$po3 = Speedup::delayPopups('<body><div class="ba-modal-backdrop" data-id="item-1"><div class="ba-lightbox"></div></div><script defer src="/media/templates/site/gridbox/js/gridbox.js?883f9e"></script></body>');
$check('popups G3: wrapper after the deferred gridbox.js', str_contains($po3, 'gridbox.js?883f9e"></script><script>(function(w){function hook(){var o=w.initLightbox;'), true);
$check('popups G3: hooked on DOMContentLoaded when Gridbox has not run yet', str_contains($po3, 'w.initLightbox?hook():w.document.addEventListener("DOMContentLoaded",hook)'), true);

// ---------------------------------------------------------------- 0.0.31: post sliders in rows
$sl = '<html><head></head><body><div class="ba-item-recent-posts-slider ba-item mt-rows-2 mt-rows-phone-1" id="item-1"></div><script src="/templates/gridbox/js/gridbox.js?2.20.4.0"></script></body></html>';
$so = PostRows::apply($sl);
$check('rows: script right after gridbox.js', str_contains($so, 'gridbox.js?2.20.4.0"></script><script>(function(w,d){var a;') && str_contains($so, 'a.mtRows=1'), true);
$check('rows: style in head', str_contains($so, '<style id="mertools-rows">.slideshow-content .mt-rows{'), true);
$check('rows: idempotent', PostRows::apply($so), $so);
$check('rows: slider without class unchanged', PostRows::apply(str_replace(' mt-rows-2 mt-rows-phone-1', '', $sl)), str_replace(' mt-rows-2 mt-rows-phone-1', '', $sl));
$check('rows: only phone class counts', PostRows::wanted('<div class="ba-item-related-posts-slider ba-item mt-rows-phone-2">'), true);
$check('rows: other element with the class ignored', PostRows::wanted('<div class="ba-item-text ba-item mt-rows-2">'), false);
$check('rows: recently viewed products', PostRows::wanted('<div class="ba-item-recently-viewed-products ba-item mt-rows-3">'), true);
$check('rows: no gridbox.js = unchanged', PostRows::apply('<div class="ba-item-recent-posts-slider mt-rows-2"></div>'), '<div class="ba-item-recent-posts-slider mt-rows-2"></div>');

// ---------------------------------------------------------------- header backgrounds
$h = '<div class="lazy-load-image x"></div><header class="header"><div class="ba-section row-fluid lazy-load-image" id="a"></div><div class="lazy-load-image"></div></header><div class="lazy-load-image"></div>';
$check('header backgrounds shown, others kept', Speedup::headerBackgrounds($h),
    '<div class="lazy-load-image x"></div><header class="header"><div class="ba-section row-fluid" id="a"></div><div></div></header><div class="lazy-load-image"></div>');
$check('header pictures keep their class (Gridbox loads them)', Speedup::headerBackgrounds('<header><img src="P" class="lazy-load-image" data-gridbox-lazyload-src="/m.jpg"></header>'),
    '<header><img src="P" class="lazy-load-image" data-gridbox-lazyload-src="/m.jpg"></header>');

// ---------------------------------------------------------------- main photo
$p = '<title>T</title></head><body><div class="slideshow-content ba-field-content lightbox-enabled lazy-load-image" tabindex="0"> <li class="item active"><div class="ba-slideshow-img" data-src="https://www.merserwis.pl/images/p.jpg" style="background-image: url(https://www.merserwis.pl/images/p.jpg);"></div></li>'
    . '<div class="slideshow-content lazy-load-image"> <li class="item active"><div class="ba-slideshow-img" data-src="/second.jpg"></div></li>';
[$o, $photo] = Speedup::mainPhoto($p);
$check('main photo address', $photo, 'https://www.merserwis.pl/images/p.jpg');
$check('first slideshow shown at once', $has($o, '<div class="slideshow-content ba-field-content lightbox-enabled" tabindex="0">'), true);
$check('second slideshow left lazy', $has($o, '<div class="slideshow-content lazy-load-image">'), true);
$check('preload after the title', $has(Speedup::preloadImage($o, $photo), '<title>T</title><link rel="preload" as="image" href="https://www.merserwis.pl/images/p.jpg" fetchpriority="high"></head>'), true);
$check('no slideshow: nothing', Speedup::mainPhoto('<p>x</p>'), ['<p>x</p>', null]);

// ---------------------------------------------------------------- page shown at once (Gridbox deferred loading)
$dl = '<html><head><title>T</title><style type="text/css">.a{}</style><script class="exclude-deffer">x()</script></head>'
    . '<body class="com_gridbox page " style="opacity: 0; overflow: hidden; margin: 0;"><div class="body">C</div>'
    . '<link rel="preload" href="/f.woff" as="font" type="font/woff" crossorigin="anonymous">'
    . '<link href="/a.css?1" rel="preload" nonce="N" as="style">' . "\n"
    . '<link href="//fonts.googleapis.com/css?family=Roboto&amp;display=swap" rel="preload" as="style">'
    . '<link rel="preload" as="image" href="/p.jpg"><script src="/g.js"></script></body></html>';
$sa = Speedup::showAtOnce($dl);
$check('show at once: style sheets back in the head, in order, after the inline styles',
    $has($sa, '<script class="exclude-deffer">x()</script><link href="/a.css?1" rel="stylesheet" nonce="N"><link href="//fonts.googleapis.com/css?family=Roboto&amp;display=swap" rel="stylesheet"></head>'), true);
$check('show at once: body visible, its class kept', $has($sa, '<body class="com_gridbox page "><div class="body">C</div>'), true);
$check('show at once: font and image preloads stay', $has($sa, '<link rel="preload" href="/f.woff" as="font"') && $has($sa, '<link rel="preload" as="image" href="/p.jpg">'), true);
$check('show at once: no style preload left in the body', preg_match('#<body.*as="style"#s', $sa), 0);
$check('show at once: scripts stay at the end', $has($sa, '<script src="/g.js"></script></body>'), true);
$check('show at once: idempotent', Speedup::showAtOnce($sa), $sa);
$check('show at once: deferred loading off = nothing', Speedup::showAtOnce('<head></head><body class="x"><link href="/a.css" rel="preload" as="style"></body>'),
    '<head></head><body class="x"><link href="/a.css" rel="preload" as="style"></body>');
$check('show at once: other body styles kept', $has(Speedup::showAtOnce('<head></head><body style="color:red; opacity:0; overflow:hidden; margin:0"></body>'), '<body style="color:red;"></body>'), true);
$check('show at once: compressed HTML (one line)', $has(Speedup::showAtOnce(str_replace("\n", '', $dl)), '<link href="/a.css?1" rel="stylesheet" nonce="N"><link href="//fonts'), true);

// ---------------------------------------------------------------- video background
$g = '<script src="/templates/gridbox/js/gridbox.js?2.20.4.0"></script><script src="/x.js"></script>';
$v = Speedup::delayVideoBackground($g, 3);
$check('video delay right after gridbox.js', str_starts_with($v, '<script src="/templates/gridbox/js/gridbox.js?2.20.4.0"></script><script>(function(w,d){function hook(){var a=w.app;'), true);
$check('video delay: 3000 ms', $has($v, 'setTimeout(run,3000)'), true);
$check('video delay: before the next script', $has($v, '})(window,document);</script><script src="/x.js"></script>'), true);
$g3v = Speedup::delayVideoBackground('<script defer src="/media/templates/site/gridbox/js/gridbox.js?883f9e"></script>', 3);
$check('video delay G3: after the deferred gridbox.js, hooked on DOMContentLoaded', $has($g3v, 'gridbox.js?883f9e"></script><script>(function(w,d){function hook(){var a=w.app;')
    && $has($g3v, 'w.app?hook():d.addEventListener("DOMContentLoaded",hook)})(window,document);</script>'), true);
$check('no gridbox.js: nothing', Speedup::delayVideoBackground('<p>x</p>', 3), '<p>x</p>');
$check('video as on computers: no phone code', $has($v, 'matchMedia'), false);
$n = Speedup::delayVideoBackground($g, 3, 'none', 768, '', '#1a1a1a');
$check('phones without video: width and colour', $has($n, 'matchMedia("(max-width:768px)")') && $has($n, 'var col="#1a1a1a",img="",pic=0;'), true);
$check('phones without video: colour at DOMContentLoaded, no start', $has($n, 'if(ph){d.readyState==="loading"?d.addEventListener("DOMContentLoaded",paint):paint()}') && $has($n, 'if(ph){paint();return}'), true);
$check('phones without video: elsewhere still delayed', $has($n, 'setTimeout(run,3000)'), true);
$i = Speedup::delayVideoBackground($g, 3, 'image', 600, '/images/hero "x".webp', '#000');
$check('phone picture: chosen, quotes escaped', $has($i, 'img="/images/hero \\u0022x\\u0022.webp",pic=1') && $has($i, 'max-width:600px'), true);
$check('phone picture: YouTube thumbnail fallback', $has($i, 'https://i.ytimg.com/vi/"+v.id+"/hqdefault.jpg'), true);
$check('bad colour dropped', $has(Speedup::delayVideoBackground($g, 3, 'none', 768, '', 'red;}</script>'), 'var col="",'), true);
$check('unknown phone mode = video', Speedup::delayVideoBackground($g, 3, 'x'), $v);
$check('width clamped', $has(Speedup::delayVideoBackground($g, 3, 'none', 5), 'max-width:320px'), true);
$gz = '<script src="/templates/gridbox/js/min/0d3b2c1a9f8e7d6c5b4a39281706f5e4.min.js?2.20.5"></script><script src="/x.js"></script>';
$check('video delay: also right after Gridbox\'s compressed scripts (compress_js)', str_starts_with(Speedup::delayVideoBackground($gz, 3), '<script src="/templates/gridbox/js/min/0d3b2c1a9f8e7d6c5b4a39281706f5e4.min.js?2.20.5"></script><script>(function(w,d){function hook(){var a=w.app;'), true);
$check('video delay: another file of js/min is not Gridbox\'s', Speedup::delayVideoBackground('<script src="/templates/gridbox/js/min/index.js"></script>', 3), '<script src="/templates/gridbox/js/min/index.js"></script>');
$check('popups: also after the compressed scripts', str_contains(Speedup::delayPopups('<div class="ba-lightbox-backdrop"></div>' . $gz), '.min.js?2.20.5"></script><script>(function(w){function hook(){var o=w.initLightbox;'), true);

// ---------------------------------------------------------------- marketing scripts
$s = '<head><script type="application/json" class="joomla-script-options new">{"googletagmanager.com":1}</script>'
    . '<script type="application/ld+json">{"x":"fbq("}</script></head><body>'
    . "<script>(function(w,d,s,l,i){w[l]=w[l]||[];j.src='https://www.googletagmanager.com/gtm.js?id='+i;})(window,document,'script','dataLayer','GTM-X');</script>"
    . '<script>!function(f,b,e,v,n,t,s){fbq("init","1")}</script>'
    . '<script src="/assets/js/cookie-consent.js"></script>'
    . "<script>document.addEventListener('DOMContentLoaded', function () { cookieconsent.run({}); gtag('consent','default') });</script>"
    . '<script src="https://elfsightcdn.com/platform.js" async></script>'
    . '<script type="module" src="/x.js"></script><script src="/app.js"></script></body>';
$d = Speedup::delayScripts($s, ['googletagmanager.com', 'fbq(', 'elfsightcdn.com', 'gtag('], ['cookieconsent', 'cookie-consent'], 0);
$check('3 scripts delayed', substr_count($d, '<script type="text/mertools-delay"'), 3);
$check('JSON blocks untouched', $has($d, '<script type="application/json" class="joomla-script-options new">{"googletagmanager.com":1}</script><script type="application/ld+json">'), true);
$check('cookie consent kept (also with gtag in it)', $has($d, "<script>document.addEventListener('DOMContentLoaded', function () { cookieconsent.run({});"), true);
$check('external script keeps its attributes', $has($d, '<script type="text/mertools-delay" src="https://elfsightcdn.com/platform.js" async></script>'), true);
$check('module untouched', $has($d, '<script type="module" src="/x.js"></script>'), true);
$check('loader before </body>, no timer at 0', $has($d, '})(window,document);</script></body>') && !$has($d, 'setTimeout(run'), true);
$check('timer when set', $has(Speedup::delayScripts($s, ['fbq('], [], 10), 'setTimeout(run,10000)'), true);
$check('no patterns: nothing', Speedup::delayScripts($s, ['', ' '], [], 0), $s);
$check('nothing matching: nothing', Speedup::delayScripts('<script>x()</script></body>', ['fbq('], [], 0), '<script>x()</script></body>');
// 1.7.0: the type in any quoting HTML allows: inert blocks and modules are never made classic scripts
$q = "<script type='text/plain'>window.runTracker();//fbq(</script><script type=module>import 'fbq(';</script>"
    . "<script type = 'text/plain' >fbq()</script><script type=TEXT/PLAIN>fbq()</script></body>";
$check('single-quoted, bare and spaced data types untouched', Speedup::delayScripts($q, ['fbq('], [], 0), $q);
$dq = Speedup::delayScripts("<script type='text/javascript' async>fbq()</script><script type=application/javascript>fbq(2)</script></body>", ['fbq('], [], 0);
$check('single-quoted and bare JavaScript delayed, its type gone', $has($dq, '<script type="text/mertools-delay" async>fbq()</script><script type="text/mertools-delay">fbq(2)</script>'), true);
$check('data-type is not the type', substr_count(Speedup::delayScripts('<script data-type="x">fbq()</script></body>', ['fbq('], [], 0), 'text/mertools-delay"'), 2);

// 1.7.0: a Content Security Policy with nonces
$check('nonce: on a script added', Speedup::nonced('<script>x()</script>', 'TkVX+/='), '<script nonce="TkVX+/=">x()</script>');
$check('nonce: on a style added', Speedup::nonced('<style id="a">b{}</style>', 'N1'), '<style nonce="N1" id="a">b{}</style>');
$check('nonce: none = unchanged', Speedup::nonced('<script>x()</script>', ''), '<script>x()</script>');
$check('nonce: quotes cannot break out', Speedup::nonced('<script>x()</script>', 'a"b'), '<script nonce="a&quot;b">x()</script>');
$dn = Speedup::delayScripts('<script nonce="N1">fbq()</script></body>', ['fbq('], [], 0, 'N1');
$check('nonce: delay loader carries it and passes the property on', $has($dn, '<script nonce="N1">(function(w,d){var go=0;') && $has($dn, 'if(o.nonce)s.nonce=o.nonce;')
    && $has($dn, 'a.name!=="nonce"'), true);
$check('nonce: the delayed script keeps its own', $has($dn, '<script type="text/mertools-delay" nonce="N1">fbq()</script>'), true);
$check('nonce: popups wrapper', $has(Speedup::delayPopups($pg, 'N1'), '<script nonce="N1">(function(w){function hook(){var o=w.initLightbox;'), true);
$check('nonce: video delay', $has(Speedup::delayVideoBackground($g, 3, 'video', 768, '', '#000', 'N1'), '<script nonce="N1">(function(w,d){function hook(){var a=w.app;'), true);
$check('nonce: background style', $has(Speedup::backgrounds($bg, $site, $bgCopies, $vars, 'N1'), '<style nonce="N1" id="mertools-bg">'), true);
$check('nonce: icon styles left blocking (an onload would not run)', Speedup::iconStyles($page, 'N1'), $page);

// ---------------------------------------------------------------- local addresses and files
$check('local: path', Speedup::isLocal('/images/a.jpg', $site), true);
$check('local: own host', Speedup::isLocal('https://www.merserwis.pl/images/a.jpg', $site), true);
$check('local: other host', Speedup::isLocal('https://www.merserwis.pl.evil.com/a.jpg', $site), false);
$check('local: protocol-relative', Speedup::isLocal('//cdn.x/a.jpg', $site), false);
$check('path: own host', ImageSize::pathOf('https://www.merserwis.pl/images/a%20b.jpg?x=1', '/var/www/html', $site, ''), '/var/www/html/images/a b.jpg');
$check('path: site in folder', ImageSize::pathOf('/joomla/images/a.png', '/var/www/html', 'https://x.pl', '/joomla'), '/var/www/html/images/a.png');
$check('path: no traversal', ImageSize::pathOf('/images/../configuration.php', '/var/www/html', $site, ''), null);
$check('path: picture types only', ImageSize::pathOf('/images/a.svg', '/var/www/html', $site, ''), null);
$check('path: other host', ImageSize::pathOf('https://evil.com/a.jpg', '/var/www/html', $site, ''), null);

// an address with "$1" or a backslash (from the page) is put in as it is, not as a back-reference
$check('images: $ in the address kept', $has(Speedup::images('<img src="' . $ph . '" data-gridbox-lazyload-src="/images/a$1b.jpg">', $site, $size), 'src="/images/a$1b.jpg"'), true);
$check('images: backslash in the address kept', $has(Speedup::images('<img src="' . $ph . '" data-gridbox-lazyload-src="/images/a\\b.jpg">', $site, $size), 'src="/images/a\\b.jpg"'), true);
$icons = '<html><head><link rel="stylesheet" href="/media/font-awesome/css/all.css"><link rel="stylesheet" href="/media/materialize.min.css"><link rel="stylesheet" href="/media/material-icons.css"></head><body></body></html>';
$iconsOut = Speedup::iconStyles($icons);
$check('icons: font awesome async', $has($iconsOut, 'href="/media/font-awesome/css/all.css" media="print"'), true);
$check('icons: material icons async', $has($iconsOut, 'href="/media/material-icons.css" media="print"'), true);
$check('icons: materialize (a framework) untouched', $has($iconsOut, '<link rel="stylesheet" href="/media/materialize.min.css">'), true);

// ---------------------------------------------------------------- product photos as pictures
$pp = '<html><head><title>Metrel A 1715 5M - Merserwis</title><meta property="og:title" content="OG name"></head><body>'
    . '<div class="ba-item-product-slideshow ba-item" id="item-1"><div class="slideshow-wrapper"><ul class="ba-slideshow"><div class="slideshow-content ba-field-content lightbox-enabled">'
    . '<li class="item active"><div class="ba-slideshow-img" data-src="/m/s-1500.webp" style="background-image: url(/m/s-1500.webp);" data-mt-bg="1"></div></li>'
    . '<li class="item"><div class="ba-slideshow-img" data-src="https://www.merserwis.pl/images/b&amp;w.jpg" style="background-image: url(&quot;https://www.merserwis.pl/images/b&amp;w.jpg&quot;);"></div></li>'
    . '<li class="item"><div class="ba-slideshow-img" data-src="/images/lazy.jpg"></div></li>'
    . '</div><div class="ba-slideshow-dots thumbnails-dots" style="--thumbnails-dots-image-0: url(/images/a.jpg);"></div></ul></div></div>'
    . '<div class="ba-item-post-intro ba-item"><h1 class="intro-post-title">Metrel A&nbsp;1715 <b>5M</b> &amp; co</h1></div>'
    . '<div class="ba-item-field-slideshow ba-item"><li class="item active"><div class="ba-slideshow-img" style="background-image: url(/images/field.jpg);"></div></li></div>'
    . '</body></html>';
$name = Speedup::productName($pp);
$check('name: Gridbox title, tags out, entities decoded, hard space plain', $name, 'Metrel A 1715 5M & co');
$check('name: og:title when no title of a post', Speedup::productName('<meta property="og:title" content="Kane AQA &amp; co">'), 'Kane AQA & co');
$check('name: <title> last', Speedup::productName('<title> Sonel MPI-530 </title>'), 'Sonel MPI-530');
$check('name: nothing', Speedup::productName('<p>x</p>'), '');
$si = Speedup::slideImages($pp, 'Metrel A 1715', '%1$s – zdjęcie %2$d', ['/m/s-1500.webp' => [768 => '/m/s-768.webp', 480 => '/m/s-480.webp']]);
$check('slides: active one a <picture> with the copies of the background, fetched first', $has($si, '<div class="ba-slideshow-img" data-src="/m/s-1500.webp" style="background-image: url(/m/s-1500.webp);" data-mt-bg="1"><picture><source media="(max-width:480px)" srcset="/m/s-480.webp"><source media="(max-width:768px)" srcset="/m/s-768.webp"><img class="mt-slide-img" src="/m/s-1500.webp" alt="Metrel A 1715" decoding="async" draggable="false" fetchpriority="high"></picture></div>'), true);
$check('slides: second one plain <img>, quoted url, &amp; kept once, lazy, numbered text', $has($si, '<img class="mt-slide-img" src="https://www.merserwis.pl/images/b&amp;w.jpg" alt="Metrel A 1715 – zdjęcie 2" decoding="async" draggable="false" loading="lazy"></div>'), true);
$check('slides: no style = the address of data-src', $has($si, '<div class="ba-slideshow-img" data-src="/images/lazy.jpg"><img class="mt-slide-img" src="/images/lazy.jpg" alt="Metrel A 1715 – zdjęcie 3"'), true);
$check('slides: background and Gridbox markup kept', substr_count($si, 'class="ba-slideshow-img"'), 4);
$check('slides: thumbnails untouched', $has($si, '<div class="ba-slideshow-dots thumbnails-dots" style="--thumbnails-dots-image-0: url(/images/a.jpg);"></div>'), true);
$check('slides: a field slideshow (not a product) untouched', $has($si, '<div class="ba-slideshow-img" style="background-image: url(/images/field.jpg);"></div>'), true);
$check('slides: three pictures', substr_count($si, 'class="mt-slide-img"'), 3);
$check('slides: style in the head, script before </body>', $has($si, '</style></head>') && $has($si, '<style id="mertools-slide-img">') && $has($si, '</script></body>'), true);
$nv = str_replace('<li class="item active">', '<li class="item">', $pp);
$nvo = Speedup::slideImages($nv, 'X', '%1$s – zdjęcie %2$d');
$check('slides: no active slide (a variation chosen) = the first fetched first, the rest lazy', substr_count($nvo, 'fetchpriority="high"') . '/' . substr_count($nvo, 'loading="lazy"'), '1/2');
$paren = '<head></head><div class="ba-item-product-slideshow ba-item"><li class="item active"><div class="ba-slideshow-img" data-src="/images/foto%20(1).jpg" style="background-image: url(/images/foto%20(1).jpg);"></div></li></div>';
$check('slides: ")" in the file name = the whole address (data-src)', $has(Speedup::slideImages($paren, 'X', '%1$s %2$d'), 'src="/images/foto%20(1).jpg"'), true);
$check('slides: a text override with other placeholders = name and number, no error', $has(Speedup::slideImages($pp, 'X', '%1$s %2$d %3$s'), 'alt="X 2"'), true);
$check('slides: the script also fits a slide whose background comes later', $has($si, 'backgroundImage'), false);
$check('slides: the script waits for the load and follows a resize', $has($si, 'addEventListener("load",f)') && $has($si, 'addEventListener("resize"'), true);
$check('slides: done twice = once', Speedup::slideImages($si, 'X', '%1$s %2$d'), $si);
$check('slides: name with quotes escaped', $has(Speedup::slideImages($pp, 'Miernik "Pro" <5>', '%1$s %2$d'), 'alt="Miernik &quot;Pro&quot; &lt;5&gt;"'), true);
$check('slides: no name = empty text on all', substr_count(Speedup::slideImages($pp, '', '%1$s %2$d'), 'alt=""'), 3);
$check('slides: page without a product slideshow unchanged', Speedup::slideImages('<head></head><div class="ba-item-field-slideshow">x</div>', 'X', '%1$s %2$d'), '<head></head><div class="ba-item-field-slideshow">x</div>');
$check('slides: copy equal to the full one = no <picture>', $has(Speedup::slideImages($pp, 'X', '%1$s %2$d', ['/m/s-1500.webp' => [768 => '/m/s-1500.webp', 480 => '/m/s-1500.webp']]), '<picture>'), false);
$two = str_replace('</body>', '<div class="ba-item-product-slideshow ba-item"><li class="item active"><div class="ba-slideshow-img" style="background-image: url(/images/two.jpg);"></div></li></div></body>', $pp);
$check('slides: a second product slideshow too, one style', substr_count(Speedup::slideImages($two, 'X', '%1$s %2$d'), 'class="mt-slide-img"') . '/' . substr_count(Speedup::slideImages($two, 'X', '%1$s %2$d'), 'id="mertools-slide-img"'), '4/1');

$raw = '<html><head><title>T</title></head><body><div class="ba-item-product-slideshow ba-item" id="item-1"><div class="slideshow-wrapper"><ul class="ba-slideshow">'
    . '<div class="slideshow-content ba-field-content lazy-load-image lightbox-enabled"><li class="item active"><div class="ba-slideshow-img" data-src="https://www.merserwis.pl/images/slide.jpg" style="background-image: url(https://www.merserwis.pl/images/slide.jpg);"></div></li></div>'
    . '<div class="ba-slideshow-dots"></div></ul></div></div><h1 class="intro-post-title">Sonel MPI-530</h1></body></html>';
$chainVars = [];
$chain = Speedup::backgrounds($raw, $site, $bgCopies, $chainVars);
[$chain, $chainPhoto] = Speedup::mainPhoto($chain);
$chain = Speedup::slideImages($chain, Speedup::productName($chain), '%1$s – zdjęcie %2$d', $chainVars);
$check('chain as in the plugin: copies, main photo, picture with the same copies', $has($chain, '<li class="item active"><div class="ba-slideshow-img" data-src="/m/s-1500.webp" style="background-image: url(/m/s-1500.webp);" data-mt-bg="1"><picture><source media="(max-width:480px)" srcset="/m/s-480.webp"><source media="(max-width:768px)" srcset="/m/s-768.webp"><img class="mt-slide-img" src="/m/s-1500.webp" alt="Sonel MPI-530" decoding="async" draggable="false" fetchpriority="high"></picture></div></li>'), true);
$check('chain: main photo still found', $chainPhoto, '/m/s-1500.webp');

// ---------------------------------------------------------------- YouTube films: a picture and a play button until played
$yt = '<div class="responsive-video"><iframe allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen="" src="https://www.youtube-nocookie.com/embed/yiqbq_-v0RM"></iframe></div>';
$f  = Speedup::youtubeFacade($yt, 'Odtwórz film');
$doc = preg_match('#srcdoc="([^"]*)"#', $f, $sm) ? html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('yt: the frame stays, its address and attributes kept', str_starts_with($f, '<div class="responsive-video"><iframe allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen="" src="https://www.youtube-nocookie.com/embed/yiqbq_-v0RM" srcdoc="') && str_ends_with($f, '></iframe></div>'), true);
$check('yt: the player on a click, playing, on the same host', $has($doc, '<a href="https://www.youtube-nocookie.com/embed/yiqbq_-v0RM?autoplay=1" aria-label="Odtwórz film">'), true);
$check('yt: the film\'s picture', $has($doc, '<img src="https://i.ytimg.com/vi/yiqbq_-v0RM/hqdefault.jpg" alt="" decoding="async">'), true);
$check('yt: lazy, a title, marked', [$has($f, ' loading="lazy"'), $has($f, ' title="Odtwórz film"'), $has($f, ' data-mt-yt="yiqbq_-v0RM"')], [true, true, true]);
$check('yt: idempotent', Speedup::youtubeFacade($f, 'Odtwórz film'), $f);
$f = Speedup::youtubeFacade('<iframe src="https://www.youtube.com/embed/abcdefghijk?start=30&amp;showinfo=1&amp;controls=1&amp;autoplay=0" frameborder="0" allowfullscreen=""></iframe>', 'Play');
$doc = preg_match('#srcdoc="([^"]*)"#', $f, $sm) ? html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('yt: Gridbox\'s parameters kept, autoplay=0 made 1, & escaped in the document', $has($doc, 'href="https://www.youtube.com/embed/abcdefghijk?start=30&amp;showinfo=1&amp;controls=1&amp;autoplay=1"'), true);
$check('yt: no allow → one that lets it play', $has($f, ' allow="autoplay; encrypted-media; picture-in-picture; fullscreen"'), true);
$f = Speedup::youtubeFacade('<iframe allowfullscreen="allowfullscreen" height="450" src="//www.youtube.com/embed/abcdefghijk" width="800" title="Film &quot;A&quot;" allow="encrypted-media"></iframe>', 'Play');
$check('yt: a protocol-relative address played over https', $has(html_entity_decode($f), 'https://www.youtube.com/embed/abcdefghijk?autoplay=1'), true);
$check('yt: its title kept, autoplay added to its allow', [$has($f, 'title="Film &quot;A&quot;"'), substr_count($f, ' title='), $has($f, 'allow="encrypted-media; autoplay"')], [true, 1, true]);
// a playlist given with its first film: that film's picture, the list kept for the player
$f = Speedup::youtubeFacade('<iframe src="https://www.youtube.com/embed/bHYXIThpjgA?list=PLUZoa45E6Xug&amp;index=2" title="Nasze filmy" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen=""></iframe>', 'Odtwórz film');
$doc = preg_match('#srcdoc="([^"]*)"#', $f, $sm) ? html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('yt list: the first film\'s picture', $has($doc, '<img src="https://i.ytimg.com/vi/bHYXIThpjgA/hqdefault.jpg"'), true);
$check('yt list: the player on a click with the list, playing', $has($doc, '<a href="https://www.youtube.com/embed/bHYXIThpjgA?list=PLUZoa45E6Xug&amp;index=2&amp;autoplay=1" aria-label="Odtwórz film">'), true);
$check('yt list: its title, loading and allow kept, none added', [substr_count($f, ' title='), substr_count($f, ' loading='), substr_count($f, ' allow='), $has($f, ' data-mt-yt="bHYXIThpjgA"')], [1, 1, 1, true]);
$f = Speedup::youtubeFacade('<iframe src="https://www.youtube-nocookie.com/embed/abcdefghijk?playlist=bHYXIThpjgA,yiqbq_-v0RM&amp;loop=1"></iframe>', 'P');
$check('yt list: a list of films (playlist=) the same', $has(html_entity_decode($f), 'href="https://www.youtube-nocookie.com/embed/abcdefghijk?playlist=bHYXIThpjgA%2Cyiqbq_-v0RM&amp;loop=1&amp;autoplay=1"'), true);
foreach ([
    'a video background (enablejsapi)' => '<iframe src="https://www.youtube.com/embed/AZvIC1iEfYw?controls=0&amp;loop=1&amp;enablejsapi=1&amp;widgetid=1"></iframe>',
    'autoplay=1' => '<iframe src="https://www.youtube.com/embed/abcdefghijk?autoplay=1&amp;mute=1"></iframe>',
    'a playlist without a film' => '<iframe src="https://www.youtube.com/embed/videoseries?list=PL9qelGYjhWdQ9qljGK"></iframe>',
    'VIDEOSERIES' => '<iframe src="https://www.youtube-nocookie.com/embed/VideoSeries?si=x&amp;list=PL9qelGYjhWdQ9qljGK"></iframe>',
    'a channel\'s live stream' => '<iframe src="https://www.youtube.com/embed/live_stream?channel=UCabcdefghijklmnopqrstuv"></iframe>',
    'a list played by itself' => '<iframe src="https://www.youtube.com/embed/abcdefghijk?list=PL9qelGYjhWdQ9qljGK&amp;autoplay=1"></iframe>',
    'sandbox' => '<iframe sandbox="" src="//www.youtube.com/embed/CclovtQTWQc"></iframe>',
    'its own srcdoc' => '<iframe srcdoc="x" src="https://www.youtube.com/embed/abcdefghijk"></iframe>',
    'another site' => '<iframe src="https://player.vimeo.com/video/123/embed/x"></iframe>',
    'youtube.com.evil' => '<iframe src="https://www.youtube.com.evil.pl/embed/abcdefghijk"></iframe>',
    'a script\'s string' => '<script>var x = \'<iframe src="https://www.youtube.com/embed/\' + id + \'"></iframe>\';</script>',
] as $what => $in) {
    $check('yt: left as it is: ' . $what, Speedup::youtubeFacade($in, 'Play'), $in);
}
$scripted = '<script>const video = "<iframe src=\'https://www.youtube.com/embed/abcdefghijk\'></iframe>";</script>'
    . '<style>/* <iframe src="https://www.youtube.com/embed/abcdefghijk"> */</style><textarea><iframe src="https://www.youtube.com/embed/abcdefghijk"></textarea>';
$check('yt: a frame in a script, a style or a textarea is their text', Speedup::youtubeFacade($scripted, 'P'), $scripted);
$after = Speedup::youtubeFacade($scripted . '<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe><SCRIPT type="x">a</SCRIPT >', 'P');
$check('yt: the frame after them still made a picture, the rest as it was', [str_starts_with($after, $scripted . '<iframe src="https://www.youtube.com/embed/abcdefghijk" srcdoc="'), str_ends_with($after, '></iframe><SCRIPT type="x">a</SCRIPT >')], [true, true]);
$nf = Speedup::youtubeFacade('<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>', 'P', 'AbCdEf0123456789+/==');
$check('yt: the style of the frame\'s document has the page\'s nonce', $has($nf, 'srcdoc="&lt;!DOCTYPE html&gt;&lt;meta charset=&quot;utf-8&quot;&gt;&lt;style nonce=&quot;AbCdEf0123456789+/==&quot;&gt;'), true);
$check('yt: without a nonce none', $has(Speedup::youtubeFacade('<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>', 'P'), 'nonce'), false);
$check('yt: a ">" in a quoted value is not the end of the tag', $has(Speedup::youtubeFacade('<iframe title="A > B" src="https://www.youtube.com/embed/abcdefghijk"></iframe>', 'P'), 'title="A > B" src="https://www.youtube.com/embed/abcdefghijk" srcdoc="'), true);
$check('yt: a quote in the label cannot leave the attribute', $has(Speedup::youtubeFacade('<iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe>', 'a"b<c'), 'title="a&quot;b&lt;c"'), true);

// ---------------------------------------------------------------- Vimeo films: the same, the picture asked from Vimeo once
$pic   = 'https://i.vimeocdn.com/video/452001751-8216e0571c-d_1280?region=us';
$asked = [];
$known = function (string $id, string $h) use ($pic, &$asked): ?string {
    $asked[] = $id . '/' . $h;

    return $id === '404' ? null : ($id === '666' ? 'https://evil.example/x.jpg' : $pic);
};
$vm  = '<iframe src="https://player.vimeo.com/video/76979871?autoplay=0&amp;loop=0" frameborder="0" allowfullscreen></iframe>';
$f   = Speedup::videoFacade($vm, 'Odtwórz film Vimeo', '', false, $known);
$doc = preg_match('#srcdoc="([^"]*)"#', $f, $sm) ? html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('vimeo: Gridbox\'s Video frame: the player on a click, playing', $has($doc, '<a href="https://player.vimeo.com/video/76979871?autoplay=1&amp;loop=0" aria-label="Odtwórz film Vimeo">'), true);
$check('vimeo: the picture Vimeo gave', $has($doc, '<img src="https://i.vimeocdn.com/video/452001751-8216e0571c-d_1280?region=us"'), true);
$check('vimeo: marked, lazy, allowed to play', [$has($f, ' data-mt-vimeo="76979871"'), $has($f, ' loading="lazy"'), $has($f, ' allow="autoplay;')], [true, true, true]);
$check('vimeo: idempotent', Speedup::videoFacade($f, 'P', '', false, $known), $f);
$asked = [];
$f   = Speedup::videoFacade('<iframe src="https://player.vimeo.com/video/123456?h=ab12cd34ef&amp;badge=0"></iframe>', 'P', '', false, $known);
$doc = preg_match('#srcdoc="([^"]*)"#', $f, $sm) ? html_entity_decode($sm[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('vimeo: an unlisted film asked with its h=, the player keeps it', [$asked, $has($doc, 'href="https://player.vimeo.com/video/123456?h=ab12cd34ef&amp;badge=0&amp;autoplay=1"')], [['123456/ab12cd34ef'], true]);
$check('vimeo: YouTube not touched when only Vimeo is asked', Speedup::videoFacade($yt, 'P', '', false, $known), $yt);
$check('vimeo: Vimeo not touched by the YouTube facade', Speedup::youtubeFacade($vm, 'P'), $vm);
$asked = [];
foreach ([
    'a background' => '<iframe src="https://player.vimeo.com/video/76979871?background=1"></iframe>',
    'autoplay=1' => '<iframe src="https://player.vimeo.com/video/76979871?autoplay=1&amp;muted=1"></iframe>',
    'no picture (private, refused)' => '<iframe src="https://player.vimeo.com/video/404"></iframe>',
    'a picture not of Vimeo' => '<iframe src="https://player.vimeo.com/video/666"></iframe>',
    'vimeo.com.evil' => '<iframe src="https://player.vimeo.com.evil.pl/video/76979871"></iframe>',
    'not a film\'s number' => '<iframe src="https://player.vimeo.com/video/abc"></iframe>',
    'sandbox' => '<iframe sandbox src="https://player.vimeo.com/video/76979871"></iframe>',
] as $what => $in) {
    $check('vimeo: left as it is: ' . $what, Speedup::videoFacade($in, 'P', '', false, $known), $in);
}
$check('vimeo: a background or autoplay film not even asked for', \in_array('76979871/', $asked, true), false);
$check('vimeo: a picture of Vimeo only', [Speedup::vimeoPicture($pic), Speedup::vimeoPicture('https://i.vimeocdn.com/x.jpg" onerror="x'), Speedup::vimeoPicture('http://i.vimeocdn.com/x.jpg')], [true, false, false]);

$vfile = sys_get_temp_dir() . '/mt-vimeo-' . getmypid() . '.json';
@unlink($vfile);
$urls  = [];
$fetch = function (string $url) use (&$urls): ?string {
    $urls[] = $url;

    return str_contains($url, '%2F404') ? null : json_encode(['thumbnail_url' => 'https://i.vimeocdn.com/video/1-a-d_1280?region=us']);
};
$t = new VimeoThumbs($vfile, $fetch, 1000000, 2);
$check('thumbs: asked from oEmbed', [$t->get('76979871'), $urls], ['https://i.vimeocdn.com/video/1-a-d_1280?region=us', ['https://vimeo.com/api/oembed.json?width=1280&url=https%3A%2F%2Fvimeo.com%2F76979871']]);
$check('thumbs: a refused one null', $t->get('404'), null);
$check('thumbs: at most 2 asked per page', [$t->get('5'), \count($urls)], [null, 2]);
$check('thumbs: a known one from memory', [$t->get('76979871'), \count($urls)], ['https://i.vimeocdn.com/video/1-a-d_1280?region=us', 2]);
$check('thumbs: a bad id or h never asked', [$t->get('1/../x'), $t->get('1', 'zz'), \count($urls)], [null, null, 2]);
$t->save();
$t = new VimeoThumbs($vfile, $fetch, 1000000 + VimeoThumbs::FAILED - 1, 5);
$check('thumbs: kept in the file, a refusal too for a day', [$t->get('76979871'), $t->get('404'), \count($urls)], ['https://i.vimeocdn.com/video/1-a-d_1280?region=us', null, 2]);
$t = new VimeoThumbs($vfile, $fetch, 1000000 + VimeoThumbs::FAILED + 1, 5);
$check('thumbs: a refusal asked again after a day, a known one not', [$t->get('404'), $t->get('76979871'), \count($urls)], [null, 'https://i.vimeocdn.com/video/1-a-d_1280?region=us', 3]);
// two requests at once: each keeps what it asked, neither loses the other's
@unlink($vfile);
$one = new VimeoThumbs($vfile, $fetch, 2000000, 5);
$two = new VimeoThumbs($vfile, $fetch, 2000000, 5);
$one->get('111');
$two->get('222');
$one->save();
$two->save();
$urls = [];
$t = new VimeoThumbs($vfile, $fetch, 2000001, 5);
$check('thumbs: two requests at once, both films kept', [$t->get('111') !== null, $t->get('222') !== null, \count($urls)], [true, true, 0]);
$check('thumbs: only a picture of Vimeo from the answer', [VimeoThumbs::picture('{"thumbnail_url":"https://evil.example/a.jpg"}'), VimeoThumbs::picture('nonsense'), VimeoThumbs::picture(null)], [null, null, null]);
@unlink($vfile);

// ---------------------------------------------------------------- Gridbox's Video with its own picture: one click plays
$thumb = '<body><div class="ba-video-wrapper"><div class="video-lazy-load-thumbnail" style="background-image: url(https://img.youtube.com/vi/abcdefghijk/maxresdefault.jpg);"><i class="ba-icons ba-icon-play-circle"></i></div></div></body>';
$lp = Speedup::youtubeLazyPlay($thumb, 'AbCdEf0123456789+/==');
$check('lazy play: the script before </body>, with the nonce', [str_contains($lp, '<script nonce="AbCdEf0123456789+/==">(function(w,d){'), str_ends_with($lp, '</script></body>')], [true, true]);
$check('lazy play: the page otherwise as it was', preg_replace('#<script\b.*?</script>#s', '', $lp), $thumb);
$check('lazy play: once', Speedup::youtubeLazyPlay($lp), $lp);
$check('lazy play: no picture of Gridbox, no script', Speedup::youtubeLazyPlay('<body><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe></body>'), '<body><iframe src="https://www.youtube.com/embed/abcdefghijk"></iframe></body>');
$check('lazy play: the class only in CSS is no picture', Speedup::youtubeLazyPlay('<style>.video-lazy-load-thumbnail{x:1}</style><body></body>'), '<style>.video-lazy-load-thumbnail{x:1}</style><body></body>');
$check('lazy play: without a nonce none', str_contains(Speedup::youtubeLazyPlay($thumb), 'nonce'), false);
$check('lazy play: a missing maxresdefault.jpg replaced by hqdefault.jpg', str_contains($lp, 'function thumbs(){') && str_contains($lp, '/hqdefault.jpg'), true);

// ---------------------------------------------------------------- background video fills its section
$gb = '<head><title>t</title></head><body><script src="/templates/gridbox/js/gridbox.js?1"></script></body>';
$vc = Speedup::videoCover($gb, 'N1');
$check('cover: a style before </head>, with the nonce', str_contains($vc, '<style nonce="N1" id="mertools-vcover">@supports (width:1cqw){') && str_contains($vc, '}</style></head>'), true);
$check('cover: the page otherwise as it was', preg_replace('#<style\b.*?</style>#s', '', $vc), $gb);
$check('cover: once', Speedup::videoCover($vc, 'N1'), $vc);
$check('cover: also with Gridbox\'s compressed scripts (compress_js)', str_contains(Speedup::videoCover('<head></head><body><script src="/templates/gridbox/js/min/0123abcd.min.js?1"></script></body>'), 'id="mertools-vcover"'), true);
$check('cover: not a Gridbox page', Speedup::videoCover('<head></head><body></body>'), '<head></head><body></body>');

// Google maps in frames: a button until clicked (frameFacade)
$mf  = fn (string $h, string $l, string $n = '', string $no = '') => Speedup::frameFacade($h, ['map' => [$l, $n]], $no);
$map = '<iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2442.57!2d20.99!3d52.2!4m2!3m1!1s0x0%3A0x1!5e0!3m2!1spl!2spl!4v1" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>';
$f   = $mf('<p>a</p>' . $map, 'Pokaż mapę', 'Mapa Google wczyta się po kliknięciu.', 'N1');
$doc = preg_match('#\ssrcdoc="([^"]*)"#', $f, $d) ? html_entity_decode($d[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('map: the frame keeps its address, size and attributes', str_starts_with($f, '<p>a</p>' . substr($map, 0, -strlen('></iframe>'))), true);
$check('map: its document a link to the map in the frame itself', str_contains($doc, '<a href="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2442.57!2d20.99!3d52.2!4m2!3m1!1s0x0%3A0x1!5e0!3m2!1spl!2spl!4v1">'), true);
$check('map: the button and the line', str_contains($doc, '<span><i></i>Pokaż mapę</span><small>Mapa Google wczyta się po kliknięciu.</small>'), true);
$check('map: the style with the nonce, no script', str_contains($doc, '<style nonce="N1">') && !str_contains($doc, '<script'), true);
$check('map: marked, titled, its own loading kept', str_contains($f, ' data-mt-map="1" title="Pokaż mapę">') && substr_count($f, 'loading=') === 1, true);
$check('map: idempotent', $mf($f, 'Pokaż mapę'), $f);
$g2 = $mf('<IFRAME SRC="//maps.google.pl/maps?q=Warszawa&amp;output=embed"></IFRAME>', 'Map');
$check('map: an old maps?…&output=embed of any Google, made https', str_contains(html_entity_decode($g2), '<a href="https://maps.google.pl/maps?q=Warszawa&amp;output=embed">') && str_contains($g2, ' loading="lazy"'), true);
$check('map: My Maps', str_contains($mf('<iframe src="https://www.google.com/maps/d/embed?mid=1abc&amp;ehbc=2E312F"></iframe>', 'Map'), 'data-mt-map'), true);
$check('map: an Embed API address with a key', str_contains($mf('<iframe src="https://www.google.com/maps/embed/v1/place?key=K&amp;q=Warszawa"></iframe>', 'Map'), 'data-mt-map'), true);
$same = ['<iframe src="https://www.google.com/maps/place/Warszawa"></iframe>', '<iframe src="https://www.google.com/maps?q=Warszawa"></iframe>',
    '<iframe src="https://evil.example/maps/embed?pb=1"></iframe>', '<iframe src="https://www.google.com.evil.example/maps/embed?pb=1"></iframe>',
    '<iframe sandbox src="https://www.google.com/maps/embed?pb=1"></iframe>', '<iframe srcdoc="x" src="https://www.google.com/maps/embed?pb=1"></iframe>',
    '<a href="https://www.google.com/maps/embed?pb=1">map</a>'];
$check('map: not a map to embed, another site, sandbox, srcdoc, a link: as they are', array_map(fn ($h) => $mf($h, 'Map'), $same), $same);
$code = '<script>var x = "<iframe src=\'https://www.google.com/maps/embed?pb=1\'></iframe>";</script><style>/* <iframe src="https://www.google.com/maps/embed?pb=1"> */</style><textarea><iframe src="https://www.google.com/maps/embed?pb=1"></iframe></textarea>';
$check('map: a frame in a script, style or textarea as it is (a quote of srcdoc would break the script)', $mf($code . $map, 'Map'), $code . $mf($map, 'Map'));
$check('map: a quote or tag in the label escaped', str_contains(html_entity_decode($mf($map, '"<b>"')), '<span><i></i>&quot;&lt;b&gt;&quot;</span></a>'), true);

// Google's calendar and Jotform's forms in frames: a button until clicked (1.21.4), the frames as on andersa21a (made-up IDs)
$kinds = ['map' => ['Pokaż mapę', ''], 'calendar' => ['Pokaż kalendarz', 'Kalendarz Google wczyta się po kliknięciu.'], 'jotform' => ['Pokaż formularz', 'Formularz Jotform wczyta się po kliknięciu.']];
$cal   = '<iframe src="https://calendar.google.com/calendar/embed?height=800&amp;wkst=2&amp;ctz=Europe%2FWarsaw&amp;mode=WEEK&amp;src=Y19hYmNA&amp;color=%23F4511E" style="border-width:0" width="800" height="800" frameborder="0" scrolling="no"></iframe>';
$jf    = '<iframe id="JotFormIFrame-200000000000001" title="Booking" onload="window.parent.scrollTo(0,0)" allowtransparency="true" src="https://form.jotform.com/200000000000001" frameborder="0" style="min-width:100%;height:539px;border:none;" scrolling="no"></iframe>';
$jfjs  = '<script src="https://cdn.jotfor.ms/s/umd/latest/for-form-embed-handler.js"></script><script>window.jotformEmbedHandler("iframe[id=\'JotFormIFrame-200000000000001\']", "https://form.jotform.com/")</script>';
$page  = "<html><body>$cal$jf$jfjs<script src=\"/x.js\"></script></body></html>";
$ff    = Speedup::frameFacade($page, $kinds, 'N1');
$docOf = fn (string $h, string $kind) => preg_match('#\ssrcdoc="([^"]*)" data-mt-frame="' . $kind . '"#', $h, $d) ? html_entity_decode($d[1], ENT_QUOTES | ENT_HTML5, 'UTF-8') : '';
$check('calendar: a link to the calendar in the frame, its button and line', str_contains($docOf($ff, 'calendar'), '<a href="https://calendar.google.com/calendar/embed?height=800&amp;wkst=2&amp;ctz=Europe%2FWarsaw&amp;mode=WEEK&amp;src=Y19hYmNA&amp;color=%23F4511E"><span><i class="calendar"></i>Pokaż kalendarz</span><small>Kalendarz Google wczyta się po kliknięciu.</small></a>'), true);
$check('calendar: the frame keeps its address and size', str_contains($ff, substr($cal, 0, -strlen('></iframe>')) . ' srcdoc='), true);
$check('jotform: a link to the form, its own title kept', str_contains($docOf($ff, 'jotform'), '<a href="https://form.jotform.com/200000000000001"><span><i class="jotform"></i>Pokaż formularz</span>') && substr_count($ff, 'title=') === 2, true);
$check('jotform: the handler and its call wait, the handler\'s address hidden from Gridbox\'s joining', str_contains($ff, '<script type="text/plain" data-mt-frame="jotform" data-mt-src="https://cdn.jotfor.ms/s/umd/latest/for-form-embed-handler.js"></script><script type="text/plain" data-mt-frame="jotform">window.jotformEmbedHandler('), true);
$check('jotform: other scripts as they are', str_contains($ff, '<script src="/x.js"></script>'), true);
$check('jotform: the opening script once, before </body>, with the nonce', substr_count($ff, '<script nonce="N1">(function(d){var w=[],b;function run(f)') === 1 && str_ends_with($ff, '})(document);</script></body></html>'), true);
$check('jotform: twice the same', Speedup::frameFacade($ff, $kinds, 'N1'), $ff);
$check('jotform off: the form and its handler as they are, the calendar still held', [str_contains($f2 = Speedup::frameFacade($page, ['calendar' => $kinds['calendar']]), $jf . $jfjs), str_contains($f2, 'data-mt-frame="calendar"')], [true, true]);
$check('jotform: the EU and a user\'s form address, /form/<id>', array_map(fn ($u) => str_contains(Speedup::frameFacade('<iframe src="' . $u . '"></iframe>', $kinds), 'data-mt-frame="jotform"'),
    ['https://form.jotformeu.com/200000000000001', 'https://eu.jotform.com/200000000000001?a=1', '//merserwis.jotform.com/form/200000000000001']), [true, true, true]);
$notOurs = ['<iframe src="https://form.jotform.com.evil.example/200000000000001"></iframe>', '<iframe src="https://evil.example/jotform.com/200000000000001"></iframe>',
    '<iframe src="https://www.jotform.com/pricing/"></iframe>', '<iframe src="https://calendar.google.com.evil.example/calendar/embed?src=x"></iframe>',
    '<iframe src="https://calendar.google.com/calendar/u/0/r"></iframe>', '<iframe src="https://evil.example/calendar/embed?src=x"></iframe>'];
$check('calendar, jotform: other addresses as they are', array_map(fn ($h) => Speedup::frameFacade($h, $kinds), $notOurs), $notOurs);
$check('the old address of a calendar, www.google.com/calendar/embed', str_contains(Speedup::frameFacade('<iframe src="https://www.google.com/calendar/embed?src=x"></iframe>', $kinds), 'data-mt-frame="calendar"'), true);
$check('no handler on the page: no opening script', str_contains(Speedup::frameFacade("<body>$jf</body>", $kinds), '<script'), false);

echo $fail === 0 ? "\nALL PASS\n" : "\n$fail FAILED\n";
exit($fail === 0 ? 0 : 1);
