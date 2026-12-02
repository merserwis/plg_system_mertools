/**
 * Integration test of Google Fonts served by the site (speed_fonts), on the docker Joomla + Gridbox (Gridbox's Google
 * Fonts on: the theme's fonts in one link to fonts.googleapis.com), with Google's real answers:
 *  - off: the page as Gridbox makes it, the browser asks Google;
 *  - on: the server asks Google once and keeps the sheet and its fonts in media/mertools-fonts; the browser asks only
 *    the site (nothing of fonts.googleapis.com or fonts.gstatic.com), the fonts load (WOFF2, its type sent) and are used;
 *  - the page cache on while another request downloads the set: that page (Google's link) is not kept;
 *  - Google not reached from the server (its name sent to 127.0.0.1 in the container's /etc/hosts): the page keeps
 *    Google's link, nothing is lost, the failure is noted (asked again after an hour).
 *
 *   MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/google-fonts.test.js [--install]
 */
'use strict';
const { execFileSync } = require('child_process');
const crypto = require('crypto');
const { C, URL_, check, sql, run, install } = require('./lib');

const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const setParams = (pairs) => sql(`UPDATE #__extensions SET params = JSON_SET(params, ${Object.entries(pairs).map(([k, v]) => `'$.${k}', ${q(v)}`).join(', ')}) WHERE ${PLUGIN}`);
const sh = (cmd) => execFileSync('docker', ['exec', C, 'sh', '-c', cmd], { encoding: 'utf8' });
const DIR = '/var/www/html/media/mertools-fonts';
const GOOGLE = /^https?:\/\/fonts\.(googleapis|gstatic)\.com\//;

run(async ({ login }) => {
  const admin = await login('light');
  if (process.argv.includes('--install')) await install(admin);
  const guest = await admin.context().browser().newContext();
  const open = async (bare = false) => {
    const page = await guest.newPage();
    const asked = [];
    const answers = {};
    page.on('request', (r) => asked.push(r.url()));
    page.on('response', (r) => { answers[r.url()] = { status: r.status(), type: r.headers()['content-type'] || '' }; });
    // bare: the address the page cache keeps (an address with parameters is never kept)
    const res = await page.goto(URL_ + (bare ? '/' : '/?mt=' + Date.now()), { waitUntil: 'load', timeout: 90000 });
    await page.evaluate(() => document.fonts.ready);
    await page.waitForTimeout(500);
    const html = await page.content();
    const fonts = await page.evaluate(() => [...document.fonts].filter((f) => f.status === 'loaded').map((f) => f.family.replace(/["']/g, '')));
    const used = await page.evaluate(() => getComputedStyle(document.body).fontFamily);
    return { page, asked, answers, html, fonts, used, hit: (await res.allHeaders())['x-mertools-cache'] === 'HIT' };
  };
  try {
    check('Gridbox\'s Google Fonts on (the test needs its link)', Number(sql('SELECT google_fonts FROM #__gridbox_website')[0][0]) === 1);
    sh(`rm -rf ${DIR}`);

    setParams({ speed_fonts: '0', speed_cache: '0' });
    const off = await open();
    check('off: Gridbox\'s link to Google on the page', /<link[^>]+href="\/\/fonts\.googleapis\.com\/css\?family=/.test(off.html));
    check('off: the browser asks Google', off.asked.some((u) => GOOGLE.test(u)));
    // the families of Gridbox's link that the page uses (not the icons' fonts, not the first one only)
    const href = (/<link[^>]+href="(\/\/fonts\.googleapis\.com\/css\?[^"]+)"/.exec(off.html) || [])[1] || '';
    const named = decodeURIComponent((/family=([^&]+)/.exec(href.replace(/&amp;/g, '&')) || [])[1] || '').split('|').map((f) => f.split(':')[0].replace(/\+/g, ' '));
    const families = named.filter((f) => off.fonts.includes(f));
    const all = (fonts) => families.every((f) => fonts.includes(f));
    check('off: the fonts of Google the page uses loaded: ' + families.join(', '), families.length > 0, named.join(', ') + ' / ' + off.fonts.join(', '));
    await off.page.close();

    setParams({ speed_fonts: '1', speed_cache: '0' });
    const t0 = Date.now();
    const on = await open();
    const first = Date.now() - t0;
    const link = (/<link[^>]+href="(\/media\/mertools-fonts\/[0-9a-f]{20}\.css)"/.exec(on.html) || [])[1];
    check('on: the link points at the kept copy', !!link, on.html.match(/<link[^>]+fonts[^>]+>/g)?.join(' '));
    check('on: no address of Google left on the page', !/fonts\.(googleapis|gstatic)\.com/.test(on.html));
    check('on: the browser asks nothing of Google', !on.asked.some((u) => GOOGLE.test(u)), on.asked.filter((u) => GOOGLE.test(u)).join(' '));
    const sheet = on.answers[URL_ + link] || {};
    check('on: the kept sheet sent as CSS', sheet.status === 200 && /text\/css/.test(sheet.type), JSON.stringify(sheet));
    const files = Object.entries(on.answers).filter(([u]) => /\/media\/mertools-fonts\/[0-9a-f]{20}\.woff2$/.test(u));
    check('on: its WOFF2 fonts loaded from the site, with their type', files.length > 0 && files.every(([, a]) => a.status === 200 && a.type === 'font/woff2'),
      JSON.stringify(files.slice(0, 3)));
    check('on: the same fonts in use as before', all(on.fonts), on.fonts.join(', '));
    check('on: the first view waited for the download, not long (' + first + ' ms)', first < 20000);
    const kept = sh(`ls ${DIR}`).split(/\s+/).filter(Boolean);
    check('the copies kept: one sheet, its fonts, nothing else', kept.filter((f) => f.endsWith('.css')).length === 1
      && kept.every((f) => /^[0-9a-f]{20}\.(css|woff2|lock)$/.test(f)), kept.join(' '));
    await on.page.close();

    const again = await open();
    check('the next view: the same copy, nothing new kept', again.html.includes(link) && sh(`ls ${DIR}`).split(/\s+/).filter(Boolean).length === kept.length);
    await again.page.close();

    // the page cache on, the set being downloaded by another request (its lock held): the page with Google's link
    // is not kept, so the next view replaces it and that page is kept
    const key = crypto.createHash('sha1').update('https:' + href.replace(/&amp;/g, '&')).digest('hex').slice(0, 20);
    sh(`rm -f ${DIR}/*.css; rm -rf /var/www/html/cache/mertools_page /var/www/html/administrator/cache/mertools_page; touch /tmp/mt-hold`);
    execFileSync('docker', ['exec', '-d', '-u', 'www-data', C, 'php', '-r',
      `$f = fopen('${DIR}/${key}.lock', 'c'); flock($f, LOCK_EX); while (is_file('/tmp/mt-hold')) { usleep(100000); clearstatcache(); }`]);
    await new Promise((r) => setTimeout(r, 1000));
    setParams({ speed_fonts: '1', speed_cache: '1' });
    try {
      const busy = await open(true);
      check('cache on, set being downloaded: Google\'s link this once', /href="\/\/fonts\.googleapis\.com\/css\?family=/.test(busy.html));
      await busy.page.close();
    } finally {
      sh('rm -f /tmp/mt-hold');
    }
    await new Promise((r) => setTimeout(r, 1000));
    const next = await open(true);
    check('…that page not kept: the next view gets the kept copy', !next.hit && next.html.includes(link), 'hit=' + next.hit);
    await next.page.close();
    const kept2 = await open(true);
    check('…and that page is kept (served from the page cache, the copy linked)', kept2.hit && kept2.html.includes(link), 'hit=' + kept2.hit);
    await kept2.page.close();
    setParams({ speed_cache: '0' });

    // Google not reached from the server
    sh(`rm -rf ${DIR} && cp /etc/hosts /tmp/mt-hosts.bak && echo '127.0.0.1 fonts.googleapis.com fonts.gstatic.com' >> /etc/hosts`);
    try {
      const down = await open();
      check('Google not reached: the page keeps Google\'s link', /<link[^>]+href="\/\/fonts\.googleapis\.com\/css\?family=/.test(down.html));
      check('…the fonts still load (from Google, as before)', all(down.fonts), down.fonts.join(', '));
      check('…the failure noted, no sheet kept', /\.failed\b/.test(sh(`ls ${DIR}`)) && !/\.css\b/.test(sh(`ls ${DIR}`)), sh(`ls ${DIR}`));
      await down.page.close();
    } finally {
      sh('cat /tmp/mt-hosts.bak > /etc/hosts && rm -f /tmp/mt-hosts.bak');
    }
    sh(`rm -rf ${DIR}`);
  } finally {
    sql(`UPDATE #__extensions SET params = ${q(params)} WHERE ${PLUGIN}`);
  }
});
