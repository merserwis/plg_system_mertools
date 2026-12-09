/**
 * Integration test of the video backgrounds held until consent (consent_video_bg) and of the maps on a click (consent_maps),
 * on the docker Joomla + Gridbox, as a guest, on a page of the copy with a YouTube video background (CRYSOUND), a Google map
 * put in its content for the test:
 *  - no choice yet: nothing of YouTube's player (youtube(-nocookie).com, googlevideo.com) after the first use and the delay,
 *    the section showing the film's picture from i.ytimg.com; "Accept" in the window starts the film on the same page;
 *  - necessary only (f0t0m0): no player, also after the first use; functional allowed (f1t0m0): the player as before;
 *  - the same background as a Vimeo film: nothing of Vimeo before a choice, its player after "Accept";
 *  - consent_video_bg off: the player without any choice (as before 1.21.2: the check fails without the fix);
 *  - the map: nothing of Google Maps before a click, the button in the frame of the same size; a click opens the map in that
 *    frame; consent_maps off: the map at once.
 *
 *   MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/consent-media.test.js [--install]
 */
'use strict';
const { URL_, check, sql, run, install } = require('./lib');

const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const setParams = (pairs) => sql(`UPDATE #__extensions SET params = JSON_SET(params, ${Object.entries(Object.assign({
  consent_enabled: '1', consent_version: '', consent_levels: ['functionality', 'tracking', 'targeting'], speed_cache: '0', speed_video: '1', speed_video_delay: '3',
  consent_video_bg: '1', consent_maps: '1' }, pairs)).map(([k, v]) => `'$.${k}', ${Array.isArray(v) ? 'JSON_ARRAY(' + v.map(q).join(', ') + ')' : q(v)}`).join(', ')}) WHERE ${PLUGIN}`);
// a published page whose section has a YouTube film as its background (JSON with or without spaces: Gridbox 3 saves it without)
const ID = Number(sql(`SELECT id FROM #__gridbox_pages WHERE published = 1 AND page_category <> 'trashed'
  AND REPLACE(style, ' ', '') LIKE '%"background":{"type":"video"%' AND REPLACE(style, ' ', '') LIKE '%"video":{"type":"youtube","id":"___________"%' ORDER BY id DESC LIMIT 1`)[0][0]);
const PAGE = URL_ + '/index.php?option=com_gridbox&view=page&id=' + ID;
const html = sql(`SELECT params FROM #__gridbox_pages WHERE id = ${ID}`)[0][0];
const MAP = '<div id="mt-map-test"><iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2442.577361138883!2d20.99977052143!3d52.2!2m3!1f0!2f0!3f0'
  + '!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNTLCsDEy!5e0!3m2!1spl!2spl!4v1" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"'
  + ' referrerpolicy="no-referrer-when-downgrade"></iframe></div>';
const PLAYER = /(^|\.)(youtube(-nocookie)?\.com|googlevideo\.com|vimeo\.com|vimeocdn\.com)$/;
const MAPS = (u) => /^https:\/\/(www\.google\.com\/maps|maps\.googleapis\.com|maps\.gstatic\.com)/.test(u);

run(async ({ login }) => {
  const admin = await login('light');
  if (process.argv.includes('--install')) await install(admin);
  const browser = admin.context().browser();
  const now = Math.floor(Date.now() / 1000);
  const visit = async (choice, vimeo = false) => {
    const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
    if (choice) await ctx.addCookies([{ name: 'mertools_consent', value: choice + '.' + now, url: URL_ }]);
    // the background as a Vimeo film: in the items Gridbox reads (editor.getItems), not in its stored page
    if (vimeo) {
      await ctx.route(/task=editor\.getItems/, async (r) => {
        const res = await r.fetch();
        await r.fulfill({ response: res, body: (await res.text()).replace(/"type":\s*"youtube",\s*"id":\s*"[\w-]{11}"/g, '"type":"vimeo","id":"76979871"') });
      });
    }
    const page = await ctx.newPage();
    const urls = [];
    page.on('request', (r) => urls.push(r.url()));
    await page.goto(PAGE + '&mt=' + Date.now(), { waitUntil: 'load', timeout: 90000 });
    // the first use of the page and MerTools' delay of video backgrounds (3 s)
    await page.mouse.move(400, 400);
    await page.mouse.wheel(0, 300);
    await page.waitForTimeout(6000);
    const player = () => urls.some((u) => PLAYER.test(new URL(u).hostname));
    return { ctx, page, urls, player };
  };
  try {
    sql(`UPDATE #__gridbox_pages SET params = ${q(MAP + html)} WHERE id = ${ID}`);
    setParams({});
    check('a page with a YouTube video background found', ID > 0, String(ID));

    let v = await visit(null);
    const pic = await v.page.evaluate(() => [...document.querySelectorAll('.ba-section,.ba-row,.ba-grid-column')]
      .map((e) => e.style.backgroundImage).find((b) => /i\.ytimg\.com\/vi\/[\w-]{11}\/(maxres|hq)default\.jpg/.test(b)) || '');
    check('no choice: nothing of YouTube\'s player after the first use and the delay', !v.player(), v.urls.filter((u) => PLAYER.test(new URL(u).hostname)).slice(0, 3).join(' '));
    check('…the section showing the film\'s picture', pic !== '', pic);
    // the map: nothing of Google before a click, the button in a frame of the map's size
    const frame = await v.page.evaluate(() => { const f = document.querySelector('#mt-map-test iframe'); const r = f.getBoundingClientRect();
      return { doc: f.hasAttribute('srcdoc'), w: Math.round(r.width), h: Math.round(r.height) }; });
    check('the map: nothing of Google Maps before a click', !v.urls.some(MAPS), v.urls.filter(MAPS).slice(0, 2).join(' '));
    check('…its frame 600 × 450 with the button', frame.doc && frame.w === 600 && frame.h === 450, JSON.stringify(frame));
    // "Accept" in the window: the film starts on the same page
    await v.page.click('.mtc-yes');
    await v.page.waitForTimeout(6000);
    check('accepted in the window: the film starts on the same page', v.player());
    await v.ctx.close();

    v = await visit('f0t0m0');
    check('necessary only: no player after the first use', !v.player());
    // the window (modal) is in the way of a click on the page until a choice is made: a visitor who allowed only the necessary
    const inFrame = v.page.frameLocator('#mt-map-test iframe');
    const label = (await inFrame.locator('a span').textContent()).trim();
    check('…the button\'s text in the site\'s language', ['Pokaż mapę', 'Show the map'].includes(label), label);
    await inFrame.locator('a').click();
    await v.page.waitForTimeout(5000);
    const opened = v.page.frames().find((f) => /google\.com\/maps\/embed/.test(f.url()));
    check('…a click opens the map in that frame', !!opened && v.urls.some((u) => /maps\.googleapis\.com|maps\.gstatic\.com/.test(u)), opened ? opened.url() : 'no frame of the map');
    await v.ctx.close();
    v = await visit('f1t0m0');
    check('functional allowed: the player as before', v.player());
    await v.ctx.close();

    // the same background as a Vimeo film: held as well, started by "Accept" on the same page
    v = await visit(null, true);
    const isVimeo = await v.page.evaluate(() => Object.values(window.app.items).some((it) => it.desktop && it.desktop.video && it.desktop.video.type === 'vimeo'));
    check('Vimeo, no choice: nothing of Vimeo\'s player', isVimeo && !v.urls.some((u) => /vimeo/.test(new URL(u).hostname)),
      JSON.stringify([isVimeo, v.urls.filter((u) => /vimeo/.test(u)).slice(0, 2)]));
    await v.page.click('.mtc-yes');
    await v.page.waitForTimeout(6000);
    check('Vimeo, accepted in the window: its player on the same page', v.urls.some((u) => /(^|\.)vimeo\.com$/.test(new URL(u).hostname)));
    await v.ctx.close();

    setParams({ consent_video_bg: '0', consent_maps: '0' });
    v = await visit(null);
    check('consent_video_bg off: the player without any choice', v.player());
    check('consent_maps off: the map at once', v.urls.some(MAPS));
    await v.ctx.close();

    // a window without the functional level: nobody could allow it, so the background is not held
    setParams({ consent_levels: ['tracking', 'targeting'] });
    v = await visit(null);
    check('no functional level in the window: the background not held', v.player());
    await v.ctx.close();
  } finally {
    sql(`UPDATE #__gridbox_pages SET params = ${q(html)} WHERE id = ${ID}`);
    sql(`UPDATE #__extensions SET params = ${q(params)} WHERE ${PLUGIN}`);
  }
});
