/**
 * Integration test of 1.21.4 on the docker Joomla + Gridbox, as a guest, on a page of the copy with a Google calendar, a Jotform
 * form (frame, Jotform's embed handler and its call, as on andersa21a.merserwis.pl) and Google's tag (gtag.js) put in its content:
 *  - the update from 1.21.3 with saved rules of "Scripts waiting for consent" adds tracking: googletagmanager.com to them;
 *  - no choice: nothing of Google's calendar, Jotform or Google's tag, no cookie of theirs; buttons in frames of the same size;
 *  - "Accept" in the window: Google's tag loads; a click on the calendar opens it in its frame; a click on the form (twice, the second
 *    while the handler loads) runs Jotform's handler and then opens the form once, with the handler's address (isIframeEmbed) and the height the form asks for;
 *  - consent_calendar and consent_jotform off, the rule taken out: all at once, as before 1.21.4.
 *
 *   MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/consent-frames.test.js [--install]
 */
'use strict';
const { URL_, check, sql, run, install } = require('./lib');

const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const setParams = (pairs) => sql(`UPDATE #__extensions SET params = JSON_SET(params, ${Object.entries(Object.assign({
  consent_enabled: '1', consent_version: '', consent_levels: ['functionality', 'tracking', 'targeting'], speed_cache: '0',
  consent_calendar: '1', consent_jotform: '1' }, pairs)).map(([k, v]) => `'$.${k}', ${Array.isArray(v) ? 'JSON_ARRAY(' + v.map(q).join(', ') + ')' : q(v)}`).join(', ')}) WHERE ${PLUGIN}`);
const OLD_RULES = 'targeting: connect.facebook.net\ntargeting: fbq(\ntargeting: facebook.com/tr?\ntargeting: snap.licdn.com\ntargeting: analytics.tiktok.com\ntracking: static.hotjar.com\ntracking: mc.yandex.ru';
const ID = Number(sql("SELECT id FROM #__gridbox_pages WHERE published = 1 AND page_category <> 'trashed' ORDER BY id DESC LIMIT 1")[0][0]);
const PAGE = URL_ + '/index.php?option=com_gridbox&view=page&id=' + ID;
const html = sql(`SELECT params FROM #__gridbox_pages WHERE id = ${ID}`)[0][0];
const FORM = '251272561018047';
const ADD = '<div id="mt-cal-test"><iframe src="https://calendar.google.com/calendar/embed?height=600&amp;wkst=2&amp;ctz=Europe%2FWarsaw&amp;mode=WEEK'
  + '&amp;src=cGwucG9saXNoI2hvbGlkYXlAZ3JvdXAudi5jYWxlbmRhci5nb29nbGUuY29t" style="border-width:0" width="800" height="600" frameborder="0" scrolling="no"></iframe></div>'
  + `<div id="mt-jf-test"><iframe id="JotFormIFrame-${FORM}" title="Booking" onload="window.parent.scrollTo(0,0)" allowtransparency="true" src="https://form.jotform.com/${FORM}"`
  + ' frameborder="0" style="min-width:100%;max-width:100%;height:539px;border:none;" scrolling="no"></iframe></div>'
  + `<script src="https://cdn.jotfor.ms/s/umd/latest/for-form-embed-handler.js"></script><script>window.jotformEmbedHandler("iframe[id='JotFormIFrame-${FORM}']", "https://form.jotform.com/")</script>`
  + '<script async src="https://www.googletagmanager.com/gtag/js?id=G-MTTEST0000"></script>'
  + "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','G-MTTEST0000');</script>";
const CAL = (u) => /^https:\/\/calendar\.google\.com\//.test(u);
const JOT = (u) => /^https:\/\/([\w-]+\.)*(jotform\.com|jotfor\.ms)\//.test(u);
const GTAG = (u) => /^https:\/\/www\.googletagmanager\.com\//.test(u);

run(async ({ login }) => {
  const admin = await login('light');
  const browser = admin.context().browser();
  const now = Math.floor(Date.now() / 1000);
  const visit = async (choice) => {
    const ctx = await browser.newContext({ viewport: { width: 1366, height: 900 } });
    if (choice) await ctx.addCookies([{ name: 'mertools_consent', value: choice + '.' + now, url: URL_ }]);
    const page = await ctx.newPage();
    const urls = [];
    page.on('request', (r) => urls.push(r.url()));
    await page.goto(PAGE + '&mt=' + Date.now(), { waitUntil: 'load', timeout: 90000 });
    await page.mouse.move(400, 400);
    await page.mouse.wheel(0, 300);
    await page.waitForTimeout(4000);
    return { ctx, page, urls };
  };
  const theirCookies = async (ctx) => (await ctx.cookies()).filter((c) => /google\.com$|jotform\.com$/.test(c.domain)).map((c) => c.domain + ':' + c.name);
  try {
    if (process.argv.includes('--install')) {
      // the rules saved by a version before 1.21.4 (its defaults), the plugin noted as 1.21.3 (its preflight reads that):
      // the update adds Google's tags to them, also when run again on a copy that has 1.21.4 already
      setParams({ consent_scripts: OLD_RULES });
      sql(`UPDATE #__extensions SET manifest_cache = JSON_SET(manifest_cache, '$.version', '1.21.3') WHERE ${PLUGIN}`);
      await install(admin);
      const rules = sql(`SELECT JSON_UNQUOTE(JSON_EXTRACT(params, '$.consent_scripts')) FROM #__extensions WHERE ${PLUGIN}`)[0][0];
      check('the update: tracking: googletagmanager.com added to the saved rules', rules === OLD_RULES + '\ntracking: googletagmanager.com', JSON.stringify(rules));
    }
    sql(`UPDATE #__gridbox_pages SET params = ${q(ADD + html)} WHERE id = ${ID}`);
    const rules = sql(`SELECT JSON_UNQUOTE(JSON_EXTRACT(params, '$.consent_scripts')) FROM #__extensions WHERE ${PLUGIN}`)[0][0];
    if (!/googletagmanager\.com/.test(rules)) setParams({ consent_scripts: OLD_RULES + '\ntracking: googletagmanager.com' });
    setParams({});

    let v = await visit(null);
    const sizes = await v.page.evaluate(() => ['#mt-cal-test', '#mt-jf-test'].map((s) => { const f = document.querySelector(s + ' iframe'); const r = f.getBoundingClientRect();
      return [f.hasAttribute('srcdoc'), Math.round(r.width), Math.round(r.height)]; }));
    check('no choice: nothing of Google\'s calendar', !v.urls.some(CAL), v.urls.filter(CAL).slice(0, 2).join(' '));
    check('…nothing of Jotform (form, handler)', !v.urls.some(JOT), v.urls.filter(JOT).slice(0, 2).join(' '));
    check('…nothing of Google\'s tag', !v.urls.some(GTAG), v.urls.filter(GTAG).slice(0, 2).join(' '));
    check('…no cookie of Google or Jotform', (await theirCookies(v.ctx)).length === 0, (await theirCookies(v.ctx)).join(' '));
    check('…the buttons in frames of their size (calendar 800 × 600, form 539 high)', sizes[0][0] && sizes[0][1] === 800 && sizes[0][2] === 600 && sizes[1][0] && sizes[1][2] === 539, JSON.stringify(sizes));
    await v.page.click('.mtc-yes');
    await v.page.waitForTimeout(4000);
    check('accepted in the window: Google\'s tag loads', v.urls.some((u) => /gtag\/js\?id=G-MTTEST0000/.test(u)));
    check('…the calendar and the form still wait for a click', !v.urls.some(CAL) && !v.urls.some(JOT));
    await v.ctx.close();

    // the window (modal) is in the way of a click on the page until a choice is made: a visitor who allowed only the necessary
    v = await visit('f0t0m0');
    check('necessary only: no Google\'s tag', !v.urls.some(GTAG));
    const cal = v.page.frameLocator('#mt-cal-test iframe');
    check('the calendar\'s button in the site\'s language', ['Pokaż kalendarz', 'Show the calendar'].includes((await cal.locator('a span').textContent()).trim()));
    await cal.locator('a').click();
    await v.page.waitForTimeout(4000);
    check('…a click opens the calendar in its frame', v.page.frames().some((f) => /calendar\.google\.com\/calendar\/embed/.test(f.url())));
    check('…the form still waits', !v.urls.some(JOT));
    const jf = v.page.frameLocator('#mt-jf-test iframe');
    check('the form\'s button in the site\'s language', ['Pokaż formularz', 'Show the form'].includes((await jf.locator('a span').textContent()).trim()));
    // clicked twice, the second while Jotform's handler still loads: one run of the held scripts
    await jf.locator('a').evaluate((a) => { a.click(); a.click(); });
    await v.page.waitForTimeout(8000);
    const loads = v.urls.filter((u) => new RegExp('^https://form\\.jotform\\.com/' + FORM + '(\\?|$)').test(u));
    const state = await v.page.evaluate(() => { const f = document.querySelector('#mt-jf-test iframe'); return [f.hasAttribute('srcdoc'), f.getAttribute('src'), Math.round(f.getBoundingClientRect().height)]; });
    check('…a click runs Jotform\'s handler', v.urls.some((u) => /cdn\.jotfor\.ms\/.*embed-handler/.test(u)));
    check('…and opens the form once, with the handler\'s address', loads.length === 1 && /isIframeEmbed=1/.test(loads[0]) && !state[0], JSON.stringify([loads, state[0]]));
    check('…in the height the form asks for (not the frame\'s 539)', state[2] !== 539 && state[2] > 100, String(state[2]));
    await v.ctx.close();

    setParams({ consent_calendar: '0', consent_jotform: '0', consent_scripts: OLD_RULES });
    v = await visit(null);
    check('consent_calendar, consent_jotform off, no rule for Google\'s tag: all at once', v.urls.some(CAL) && v.urls.some(JOT) && v.urls.some(GTAG));
    await v.ctx.close();
  } finally {
    sql(`UPDATE #__gridbox_pages SET params = ${q(html)} WHERE id = ${ID}`);
    sql(`UPDATE #__extensions SET params = ${q(params)} WHERE ${PLUGIN}`);
  }
});
