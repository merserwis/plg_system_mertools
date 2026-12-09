/**
 * The hold of video backgrounds until consent (Consent::holdVideoBackground) in a real browser, with Gridbox's own way of
 * making them stood in: app.setVideo(id, film) called for each background, inside its .ba-video-background in the item
 * (a section, a flipbox side's column, the body for the page's own), as createVideo.js does — set after the hold, as
 * Gridbox's module is loaded later. Checks: a file of the site starts at once also beside a held YouTube film; YouTube
 * and Vimeo held without the functional consent and started on the event mertools:consent; each held one's real element
 * (also a flipbox's column and the body) gets the colour, a YouTube film its picture; with the consent nothing is held.
 *
 *   node tests/consent-video.test.js        (PHP from the php:8.5-cli image, a browser from playwright-core)
 */
'use strict';
const path = require('path');
const { execFileSync } = require('child_process');
const { chromium } = require(process.env.PLAYWRIGHT || '/home/administrator2/.npm/_npx/705bc6b22212b352/node_modules/playwright-core');

const ROOT = path.resolve(__dirname, '..');
const php = 'define("_JEXEC", 1); spl_autoload_register(function ($c) { if ($c === "Joomla\\\\Registry\\\\Registry") { eval("namespace Joomla\\\\Registry; class Registry {}"); } });'
  + ' require "plg_system_mertools/src/Tool/Speedup.php"; require "plg_system_mertools/src/Tool/Consent.php";'
  + ' echo Merserwis\\Plugin\\System\\MerTools\\Tool\\Consent::holdVideoBackground(\'<script src="/templates/gridbox/js/gridbox.js"></script>\', "#123456");';
const out = execFileSync('docker', ['run', '--rm', '-v', ROOT + ':/w', '-w', '/w', 'php:8.5-cli', 'php', '-r', php], { encoding: 'utf8' });
const hold = /<script>(\(function\(w,d\)\{[\s\S]*?)<\/script>$/.exec(out)[1];

let fail = 0;
const check = (label, ok, info = '') => { if (!ok) fail++; console.log((ok ? 'OK   ' : 'FAIL ') + label + (ok || !info ? '' : '  ' + info)); };

const yt = { type: 'youtube', id: 'AZvIC1iEfYw' }, vimeo = { type: 'vimeo', id: '76979871' }, mp4 = { type: 'source', source: 'images/a.mp4' };
const PAGE = '<!DOCTYPE html><body><section class="ba-section" id="s1"></section><section class="ba-section" id="s2"></section>'
  + '<section class="ba-section" id="s3"></section><div class="ba-item-flipbox" id="f1"><div class="ba-flipbox-backside"><div class="ba-grid-column-wrapper">'
  + '<div class="ba-grid-column" id="c1"></div></div></div></div></body>';

(async () => {
  const browser = await chromium.launch();
  // g3: Gridbox 3 loads gridbox.js with defer, so the hold runs before window.app exists and hooks in on DOMContentLoaded
  const run = async (consent, g3 = false) => {
    const page = await browser.newPage();
    await page.route('https://i.ytimg.com/**', (r) => r.fulfill({ status: 404, body: '' }));
    await page.setContent(PAGE);
    return page.evaluate(({ hold, consent, yt, vimeo, mp4, g3 }) => {
      window.mertoolsConsent = consent;
      if (g3) (0, eval)(hold);
      const bg = (v) => ({ desktop: { background: { type: 'video', video: v } } });
      window.app = { items: { s1: bg(yt), s2: bg(mp4), s3: bg(vimeo),
        f1: { sides: { frontside: { desktop: { background: { type: 'none' } } }, backside: bg(yt) } } }, theme: bg(yt) };
      if (g3) document.dispatchEvent(new Event('DOMContentLoaded')); else (0, eval)(hold);
      const made = [];
      // Gridbox's module, loaded later: its player made in a div of .ba-video-background in the item
      window.app.setVideo = (id, v) => made.push(v.type + ':' + id);
      let n = 0;
      const make = (el, v) => { const id = 'v' + (n++); el.insertAdjacentHTML('beforeend', '<div class="ba-video-background"><div id="' + id + '"></div></div>'); window.app.setVideo(id, v); };
      make(document.getElementById('s1'), yt);
      make(document.getElementById('s2'), mp4);
      make(document.getElementById('s3'), vimeo);
      make(document.getElementById('c1'), yt);
      make(document.body, yt);
      const look = (e) => [e.style.backgroundColor, /hqdefault\.jpg/.test(e.style.backgroundImage)];
      const before = made.slice();
      const painted = { s1: look(document.getElementById('s1')), s2: look(document.getElementById('s2')), s3: look(document.getElementById('s3')),
        c1: look(document.getElementById('c1')), body: look(document.body) };
      return new Promise((res) => setTimeout(() => {
        const pics = { s1: look(document.getElementById('s1')), c1: look(document.getElementById('c1')), body: look(document.body) };
        window.mertoolsConsent = { functionality: true };
        window.dispatchEvent(new CustomEvent('mertools:consent', { detail: window.mertoolsConsent }));
        res({ before, after: made.slice(), painted, pics });
      }, 300));
    }, { hold, consent, yt, vimeo, mp4, g3 });
  };

  let r = await run(null);
  check('no consent: the file of the site starts at once, beside the held YouTube film', JSON.stringify(r.before) === JSON.stringify(['source:v1']), JSON.stringify(r.before));
  check('…YouTube and Vimeo held, the colour on each one\'s element: the section, a flipbox side\'s column, the body',
    ['s1', 's3', 'c1', 'body'].every((k) => r.painted[k][0] === 'rgb(18, 52, 86)') && r.painted.s2[0] === '', JSON.stringify(r.painted));
  check('…a YouTube film\'s picture (its small one when the large one is missing) on its element', r.pics.s1[1] && r.pics.c1[1] && r.pics.body[1], JSON.stringify(r.pics));
  check('…the consent given on the page: the held ones start', JSON.stringify(r.after) === JSON.stringify(['source:v1', 'youtube:v0', 'vimeo:v2', 'youtube:v3', 'youtube:v4']),
    JSON.stringify(r.after));
  r = await run({ functionality: false, tracking: true });
  check('other levels only: still held', JSON.stringify(r.before) === JSON.stringify(['source:v1']), JSON.stringify(r.before));
  r = await run({ functionality: true });
  check('functional allowed: nothing held, nothing painted', r.before.length === 5 && Object.values(r.painted).every((p) => p[0] === ''), JSON.stringify(r));
  r = await run(null, true);
  check('Gridbox 3 (deferred gridbox.js): held from DOMContentLoaded, started on the consent', JSON.stringify(r.before) === JSON.stringify(['source:v1'])
    && r.painted.s1[0] === 'rgb(18, 52, 86)' && r.after.length === 5, JSON.stringify(r));
  await browser.close();
  console.log(fail ? 'FAILED: ' + fail : 'ALL PASS');
  process.exit(fail ? 1 : 0);
})();
