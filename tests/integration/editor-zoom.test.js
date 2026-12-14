/**
 * Integration test of the devices' previews of the Gridbox editor at a zoom (2.0.5), on the docker Joomla +
 * Gridbox: the breakpoints of the site of the ticket (phone held upright 435px, sideways 768px…), Chrome with
 * the screen scaled to 90%, where 435px is 391.5 of the screen's pixels. A frame of 435px there misses
 * @media (max-width: 435px) (the control); the editor's preview of the phone held upright takes its rules and
 * Gridbox's own view of it, the phone held sideways takes its own (436–768px), the computer stays 100% wide.
 * The zoom changed with the editor open (100%, 110%, 100%, 50%): the preview fitted again each time, back to
 * exactly 435px at 100% (not narrowed a little more at each change); never down to the width of the next
 * smaller device. Breakpoints put back afterwards.
 *
 *   node tests/integration/editor-zoom.test.js [--install]
 */
'use strict';
const { check, sql, run, install } = require('./lib');

const PAGE = Number(sql("SELECT id FROM #__gridbox_pages WHERE style NOT IN ('', '{}') AND page_category <> 'trashed' ORDER BY id LIMIT 1")[0][0]);
const BEFORE = sql('SELECT breakpoints FROM #__gridbox_website WHERE id = 1')[0][0];
const POINTS = { laptop: 1250, tablet: 1100, 'tablet-portrait': 1024, phone: 768, 'phone-portrait': 435, menuBreakpoint: 1024 };
const quote = (s) => "'" + s.replace(/\\/g, '\\\\').replace(/'/g, "''") + "'";

// the window's own size: with a size of Playwright's the page's scripts would see a scale of 1
run(async ({ login, editor }) => {
  const page = await login('light');
  if (process.argv.includes('--install')) await install(page);
  sql(`UPDATE #__gridbox_website SET breakpoints = ${quote(JSON.stringify(POINTS))} WHERE id = 1`);
  try {
    check('the page sees the scale of 90%', Math.abs(await page.evaluate(() => devicePixelRatio) - 0.9) < 0.001);
    // the control: a plain frame of 435px at this scale is wider than 435px for its rules
    const control = await page.evaluate(() => new Promise((done) => {
      const f = document.createElement('iframe');
      f.style.cssText = 'width:435px;height:50px;border:0';
      f.srcdoc = '<p>x</p>';
      f.onload = () => { done(f.contentWindow.matchMedia('(max-width: 435px)').matches); f.remove(); };
      document.body.append(f);
    }));
    check('control: at 90% a frame of 435px misses @media (max-width: 435px)', control === false, String(control));

    await editor(page, PAGE);
    await page.waitForFunction(() => window.app && app.editor && app.editor.app && app.editor.app.items, null, { timeout: 60000 });
    await page.waitForTimeout(1500);
    const state = () => page.evaluate(() => {
      const f = document.querySelector('.editor-iframe');
      const w = f.contentWindow;
      return { css: f.style.width, inner: w.innerWidth, upright: w.matchMedia('(max-width: 435px)').matches,
        sideways: w.matchMedia('(min-width: 436px) and (max-width: 768px)').matches, view: w.app.view, dpr: window.devicePixelRatio };
    });
    // the device chosen in Gridbox's menu; Gridbox's own view of the preview, as it works it out itself
    const view = async (name) => {
      await page.evaluate((v) => $g('.responsive-context-menu > span[data-view="' + v + '"]').trigger('mousedown'), name);
      await page.waitForFunction((v) => app.editor.app.view === v, name, { timeout: 5000 }).catch(() => {});
      await page.waitForTimeout(800);
      return state();
    };
    const whole = (s) => Math.abs(parseFloat(s.css) * s.dpr - Math.round(parseFloat(s.css) * s.dpr)) < 0.01;
    const up = await view('phone-portrait');
    check('the preview of the phone held upright takes its rules (max-width: 435px)', up.upright && !up.sideways, JSON.stringify(up));
    check('…Gridbox\'s own view of it is the phone held upright', up.view === 'phone-portrait', JSON.stringify(up));
    check('…a whole number of the screen\'s pixels, just under 435px', parseFloat(up.css) < 435 && parseFloat(up.css) > 434 && whole(up), JSON.stringify(up));
    const side = await view('phone');
    check('the phone held sideways takes its own rules (436–768px)', side.sideways && !side.upright && side.view === 'phone', JSON.stringify(side));

    // the zoom changed while the editor is open, the phone held upright kept
    await view('phone-portrait');
    const cdp = await page.context().newCDPSession(page);
    const zoom = async (z) => {
      await cdp.send('Emulation.setDeviceMetricsOverride', { width: Math.round(1440 / z), height: Math.round(900 / z), deviceScaleFactor: z, mobile: false });
      await page.waitForTimeout(800);
      return state();
    };
    // (the width only at 100%: the 90% Chrome was started with stays under the emulated scale, where 435px
    // is no whole number of the screen's pixels; at a real 100% 435px takes the rules, as the control's frame)
    let z = await zoom(1);
    check('zoom 100%: exactly 435px again', z.css === '435px', JSON.stringify(z));
    z = await zoom(1.1);
    check('zoom 110%: fitted again, a whole number of pixels under 435px', parseFloat(z.css) < 435 && parseFloat(z.css) > 434 && whole(z) && z.upright, JSON.stringify(z));
    z = await zoom(1);
    check('back to 100%: exactly 435px, not narrowed at each change', z.css === '435px', JSON.stringify(z));
    // a device 1px narrower in Gridbox's menu (its breakpoints are whole pixels): at 50% the whole pixel below
    // 435px is 434px, that device's own width; Gridbox's width kept
    await page.evaluate(() => { document.querySelector('.responsive-context-menu > span[data-view="phone"]').dataset.width = '434px'; });
    z = await zoom(0.5);
    check('zoom 50% with a device of 434px: not down to its width', z.css === '435px', JSON.stringify(z));
    await cdp.send('Emulation.clearDeviceMetricsOverride');
    await page.evaluate(() => { document.querySelector('.responsive-context-menu > span[data-view="phone"]').dataset.width = '768px'; });

    const desk = await view('desktop');
    check('the computer stays as wide as the window', desk.css === '100%', JSON.stringify(desk));
  } finally {
    sql(`UPDATE #__gridbox_website SET breakpoints = ${BEFORE === null ? 'NULL' : quote(BEFORE)} WHERE id = 1`);
  }
  check('breakpoints put back', sql('SELECT breakpoints FROM #__gridbox_website WHERE id = 1')[0][0] === BEFORE);
}, { args: ['--force-device-scale-factor=0.9', '--window-size=1600,1000'], context: { viewport: null } });
