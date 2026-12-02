/**
 * Integration test of the version of the consent (consent_version, 1.21.1), on the docker Joomla + Gridbox, as a guest:
 *  - no version: a choice stored before (no version) is taken, the window not shown;
 *  - version "2026-12": the same choice no longer taken (the window asks again, Google's consent stays denied), nor a choice
 *    made in TermsFeed's window; a choice made now is stored with the version and taken on the next page, no window;
 *  - version changed to "2027-01": that choice asked again too; rejected then, the trackers' cookies (_ga, _fbp) go.
 *
 *   MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/consent-version.test.js [--install]
 */
'use strict';
const { URL_, check, sql, run, install } = require('./lib');

const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const setParams = (pairs) => sql(`UPDATE #__extensions SET params = JSON_SET(params, ${Object.entries(Object.assign({ consent_enabled: '1', speed_cache: '0' }, pairs))
  .map(([k, v]) => `'$.${k}', ${q(v)}`).join(', ')}) WHERE ${PLUGIN}`);
const OLD = 'f1t1m0.' + (Math.floor(Date.now() / 1000) - 86400);

run(async ({ login }) => {
  const admin = await login('light');
  if (process.argv.includes('--install')) await install(admin);
  const browser = admin.context().browser();
  const visit = async (cookies) => {
    const ctx = await browser.newContext();
    await ctx.addCookies(Object.entries(cookies).map(([name, value]) => ({ name, value, url: URL_ })));
    const page = await ctx.newPage();
    await page.goto(URL_ + '/?mt=' + Date.now(), { waitUntil: 'load', timeout: 90000 });
    await page.waitForTimeout(1500);
    const shown = await page.evaluate(() => { const b = document.querySelector('.mtc-box'); return !!b && getComputedStyle(b).display !== 'none' && b.getBoundingClientRect().height > 0; });
    const taken = await page.evaluate(() => window.mertoolsConsent ? JSON.stringify(window.mertoolsConsent) : null);
    // the last consent Google's tag was told (default or update)
    const analytics = await page.evaluate(() => {
      let a = null;
      (window.dataLayer || []).forEach((e) => { if (e && e[0] === 'consent' && e[2] && e[2].analytics_storage) a = e[2].analytics_storage; });
      return a;
    });
    return { ctx, page, shown, taken, analytics };
  };
  try {
    setParams({ consent_version: '', consent_termsfeed: '1' });
    let v = await visit({ mertools_consent: OLD });
    check('no version: a choice stored before taken, no window', !v.shown && v.taken !== null && v.analytics === 'granted', JSON.stringify([v.shown, v.taken, v.analytics]));
    await v.ctx.close();

    setParams({ consent_version: '2026-12' });
    v = await visit({ mertools_consent: OLD });
    check('version set: the choice of no version not taken, the window asks again', v.shown && v.taken === null && v.analytics === 'denied',
      JSON.stringify([v.shown, v.taken, v.analytics]));
    await v.ctx.close();
    v = await visit({ cookie_consent_user_accepted: 'true', cookie_consent_level: encodeURIComponent('{"strictly-necessary":true,"functionality":true,"tracking":true,"targeting":true}') });
    check('version set: a choice made in TermsFeed\'s window not taken', v.shown && v.taken === null, JSON.stringify([v.shown, v.taken]));
    await v.ctx.close();

    v = await visit({ mertools_consent: OLD });
    await v.page.click('.mtc-yes');
    await v.page.waitForTimeout(500);
    const stored = (await v.ctx.cookies()).find((c) => c.name === 'mertools_consent');
    check('a choice made now stored with the version', !!stored && /^f1t1m1\.\d+\.v2026-12$/.test(stored.value), stored && stored.value);
    await v.page.goto(URL_ + '/?mt=' + Date.now(), { waitUntil: 'load' });
    await v.page.waitForTimeout(1500);
    const again = await v.page.evaluate(() => ({ shown: !!document.querySelector('.mtc-box') && getComputedStyle(document.querySelector('.mtc-box')).display !== 'none'
      && document.querySelector('.mtc-box').getBoundingClientRect().height > 0, taken: !!window.mertoolsConsent }));
    check('…taken on the next page, no window', !again.shown && again.taken, JSON.stringify(again));
    await v.ctx.close();

    setParams({ consent_version: '2027-01' });
    v = await visit({ mertools_consent: stored.value });
    check('version changed: the choice of 2026-12 asked again', v.shown && v.taken === null, JSON.stringify([v.shown, v.taken]));
    await v.ctx.close();

    // rejected after the change: the trackers' cookies of the choice no longer taken go (consent_clean)
    setParams({ consent_version: '2027-01', consent_clean: '1' });
    v = await visit({ mertools_consent: OLD, _ga: 'GA1.1.123.456', _fbp: 'fb.1.123.456' });
    check('rejecting after the change: the window asked', v.shown, String(v.shown));
    await v.page.click('.mtc-no');
    await v.page.waitForTimeout(500);
    const left = (await v.ctx.cookies()).map((c) => c.name + '=' + c.value);
    check('…the cookies of Analytics and the pixel removed, the refusal stored with the version',
      !left.some((c) => /^(_ga|_fbp)=/.test(c)) && left.some((c) => /^mertools_consent=f0t0m0\.\d+\.v2027-01$/.test(c)), left.join('; '));
    await v.ctx.close();
  } finally {
    sql(`UPDATE #__extensions SET params = ${q(params)} WHERE ${PLUGIN}`);
  }
});
