/**
 * Every icon of Gridbox 2's fonts as MerTools draws it in SVG (Tool/IconFont, run in php:8.5-cli) against the font
 * itself, in Chromium: each drawn at 64 px by the font (canvas fillText, the baseline at the em's 448 of 512) and by
 * its SVG at the same height; a pixel differs when one drawing has ink there and the other none within a pixel of it
 * (smoothing of edges moves by less). An icon fails past 1 % of its ink. No site needed.
 */
'use strict';
const { execFileSync } = require('child_process');
const fs = require('fs');
const path = require('path');
const { chromium } = require(process.env.PLAYWRIGHT || '/home/administrator2/.npm/_npx/705bc6b22212b352/node_modules/playwright-core');

const ROOT = path.resolve(__dirname, '../..');
const DIR = path.join(ROOT, 'plg_system_mertools/media/icons');
const php = `define('_JEXEC', 1); require '/w/plg_system_mertools/src/Tool/IconFont.php';
use Merserwis\\Plugin\\System\\MerTools\\Tool\\IconFont;
$f = new IconFont('/w/plg_system_mertools/media/icons'); $out = [];
foreach (IconFont::PACKS as $p => $def) {
  preg_match_all('/([^{}]+)\\{\\s*content\\s*:\\s*["\\']\\\\\\\\([0-9a-f]+)/i', file_get_contents('/w/plg_system_mertools/media/icons/' . $def['css']), $r, PREG_SET_ORDER);
  $codes = [];
  foreach ($r as $m) { preg_match_all('/\\.' . preg_quote($def['prefix'], '/') . '([a-z0-9-]+):+before/', $m[1], $n); foreach ($n[1] as $k) { $codes[$k] ??= hexdec($m[2]); } }
  foreach ($f->pack($p) as $i) { $k = preg_replace('/^.*?(fa-|flaticon-|zmdi-)/', '', $i['class']); $out[$p][] = [$i['class'], $codes[$k], $i['svg']]; }
}
echo json_encode($out);`;
const all = JSON.parse(execFileSync('docker', ['run', '--rm', '-v', ROOT + ':/w', '-w', '/w', 'php:8.5-cli', 'php', '-r', php], { encoding: 'utf8', maxBuffer: 64 << 20 }));
const FONTS = { fas: 'fontawesome/fa-solid-900.woff', far: 'fontawesome/fa-regular-400.woff', fab: 'fontawesome/fa-brands-400.woff', flaticon: 'outline/flaticon.woff', zmdi: 'material/material.woff' };

let fail = 0;
const check = (label, ok, info = '') => {
  if (!ok) fail++;
  console.log((ok ? 'OK   ' : 'FAIL ') + label + (ok || !info ? '' : '  ' + info));
};

(async () => {
  const browser = await chromium.launch();
  const page = await browser.newPage();
  await page.setContent('<html><body></body></html>');
  for (const [pack, list] of Object.entries(all)) {
    const font = fs.readFileSync(path.join(DIR, FONTS[pack])).toString('base64');
    const res = await page.evaluate(async ({ font, list, pack }) => {
      const face = new FontFace('t' + pack, 'url(data:font/woff;base64,' + font + ')');
      await face.load();
      document.fonts.add(face);
      const S = 64, W = 160, H = 100;
      const canvas = () => { const c = document.createElement('canvas'); c.width = W; c.height = H; return c.getContext('2d', { willReadFrequently: true }); };
      // ink within a pixel of each point
      const near = (a) => { const o = new Uint8Array(W * H); for (let y = 0; y < H; y++) for (let x = 0; x < W; x++) if (a[(y * W + x) * 4 + 3] > 64) for (let dy = -1; dy <= 1; dy++) for (let dx = -1; dx <= 1; dx++) { const X = x + dx, Y = y + dy; if (X >= 0 && Y >= 0 && X < W && Y < H) o[Y * W + X] = 1; } return o; };
      const out = [];
      for (const [cls, code, svg] of list) {
        const a = canvas();
        a.font = S + 'px t' + pack;
        a.fillText(String.fromCodePoint(code), 10, 10 + S * 448 / 512);
        const b = canvas();
        const img = new Image();
        const vb = svg.match(/viewBox="0 0 (\d+) (\d+)"/);
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(svg.replace(/ width="[^"]+" height="1em"/, ' width="' + (S * vb[1] / vb[2]) + '" height="' + S + '"'));
        await img.decode();
        b.drawImage(img, 10, 10);
        const A = a.getImageData(0, 0, W, H).data, B = b.getImageData(0, 0, W, H).data;
        const nA = near(A), nB = near(B);
        let ink = 0, off = 0;
        for (let i = 0; i < W * H; i++) {
          const ia = A[i * 4 + 3] > 128, ib = B[i * 4 + 3] > 128;
          if (ia || ib) ink++;
          if ((ia && !nB[i]) || (ib && !nA[i])) off++;
        }
        out.push([cls, ink ? off / ink : 1]);
      }
      return out;
    }, { font, list, pack });
    const bad = res.filter((r) => r[1] > 0.01);
    check(pack + ': ' + res.length + ' icons drawn as their font draws them', bad.length === 0,
      bad.slice(0, 8).map((r) => r[0] + ' ' + (r[1] * 100).toFixed(1) + '%').join(', '));
  }
  await browser.close();
  console.log(fail ? 'FAILED: ' + fail : 'ALL PASS');
  process.exit(fail ? 1 : 0);
})();
