/**
 * Gridbox 2's Content Slider, which Gridbox 3 drops (its page and its editor leave it out, the first save of the page
 * in Gridbox 3 removes it): MerTools' control panel names the places that use it, on Gridbox 2 before the update and
 * on Gridbox 3 after it. Gridbox 2: a slider added by Gridbox's own editor to a copy of a post (the plugin installed
 * for the test if the site has not got it); Gridbox 3: a page with Gridbox 2's data of such a slider
 * (fixtures/content-slider-g2.json, saved from a run of the first). Also the dark panel of Gridbox 3: its setting
 * (Gridbox 2's) not offered, MerTools' boxes dark anyway.
 * Run: MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/content-slider.test.js
 *      MT_CONTAINER=gbxtest-joomla MT_URL=http://127.0.0.1:18087 node tests/integration/content-slider.test.js
 */
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const crypto = require('crypto');
const { run, check, sql, cli, install, C, URL_, ADMIN } = require('./lib');

const THREE = /^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]);
const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const TITLE = 'MT content slider test';
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const root = (cmd) => execFileSync('docker', ['exec', C, 'sh', '-c', cmd], { encoding: 'utf8' });
// an Administrator (no Super User: Joomla's permissions apply to them), for Gridbox 3's carousel
const MANAGER = 'mtsl' + crypto.randomBytes(3).toString('hex');
const MANAGER_PASS = crypto.randomBytes(12).toString('hex');

run(async ({ login, editor }) => {
  const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
  const added = THREE ? false : !sql("SELECT COUNT(*) FROM #__gridbox_plugins WHERE title = 'ba-content-slider'")[0][0];
  sql(`DELETE FROM #__gridbox_pages WHERE title = ${q(TITLE)}`);
  const admin = await login('light');
  try {
    await install(admin);
    const cpanel = async () => {
      await admin.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
      return admin.evaluate(() => {
        const box = document.querySelector('.mt-sliders');
        // each place: its name (without its button and the slides' content), the slides' content, the button
        const label = (li) => { const c = li.cloneNode(true); c.querySelectorAll('form, details').forEach((e) => e.remove()); return c.textContent.replace(/\s+/g, ' ').trim(); };
        if (!box) return null;
        const places = [...box.querySelectorAll(':scope > ul > li')];
        return { title: box.querySelector('.alert-heading').textContent.trim(), items: places.map(label),
          links: places.map((li) => li.querySelector(':scope > a')?.getAttribute('href')).filter(Boolean),
          slides: places.map((li) => li.querySelector('details')?.textContent.replace(/\s+/g, ' ').trim() || ''),
          buttons: places.map((li) => !!li.querySelector('form button')), all: !!box.querySelector(':scope > form button') };
      });
    };
    const before = await cpanel();
    check('Gridbox ' + (THREE ? 3 : 2) + ': no warning while no page of the site uses the slider', before === null, JSON.stringify(before));

    let id;
    if (THREE) {
      const fx = JSON.parse(fs.readFileSync(path.join(__dirname, 'fixtures/content-slider-g2.json'), 'utf8'));
      const theme = sql("SELECT id FROM #__template_styles WHERE template = 'gridbox' AND client_id = 0 ORDER BY home DESC, id LIMIT 1")[0][0];
      sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
        meta_description, meta_keywords, share_description, schema_markup, robots) VALUES (${q(TITLE)}, ${theme}, ${q(fx.params)}, ${q(fx.style)}, '{}',
        'mt-content-slider-test', '', 0, 1, 1, '', '*', NOW(), '', '', '', '', '')`);
      id = Number(sql(`SELECT MAX(id) FROM #__gridbox_pages WHERE title = ${q(TITLE)}`)[0][0]);
      await admin.goto(URL_ + '/index.php?option=com_gridbox&view=page&id=' + id, { waitUntil: 'load' });
      const shown = await admin.evaluate(() => ({ slider: document.querySelectorAll('.ba-item-content-slider').length, text: document.querySelectorAll('.ba-item-text').length }));
      check('Gridbox 3 shows the page without the slider (the case warned of)', shown.slider === 0 && shown.text > 0, JSON.stringify(shown));
    } else {
      if (added) sql("INSERT INTO #__gridbox_plugins (title, image, type, joomla_constant) VALUES ('ba-content-slider', 'plugins-content-slider', 'content', 'CONTENT_SLIDER')");
      // a copy of a post, its slider added by Gridbox's editor as a click on Content Slider does (the uploader's two images)
      const post = sql("SELECT id FROM #__gridbox_pages WHERE app_id > 0 AND page_category <> 'trashed' AND style LIKE '%\"type\":\"column\"%' ORDER BY id LIMIT 1")[0][0];
      sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
        meta_description, meta_keywords, share_description, schema_markup) SELECT ${q(TITLE)}, theme, params, style, fonts, 'mt-content-slider-test', page_category,
        app_id, page_access, 1, intro_text, language, NOW(), '', '', '', '' FROM #__gridbox_pages WHERE id = ${post}`);
      id = Number(sql(`SELECT MAX(id) FROM #__gridbox_pages WHERE title = ${q(TITLE)}`)[0][0]);
      const ed = await editor(await login('light'), id);
      const frame = ed.frames().find((f) => f.name() === 'editor-iframe');
      const made = await frame.evaluate(async () => {
        const wait = async (test) => { for (let i = 0; i < 100 && !test(); i++) await new Promise((r) => setTimeout(r, 100)); };
        const col = $g('.ba-grid-column').filter((i, el) => !el.closest('header, footer')).first();
        app.edit = col[0].id;
        app.checkModule('loadPlugin', { data: 'content-slider', selector: ['images/joomla_black.png', 'images/powered_by.png'] });
        await wait(() => document.querySelector('.ba-item-content-slider'));
        // the slides' content, as Gridbox adds elements to a column: a text in the first, a text and a button in the second
        const slider = document.querySelector('.ba-item-content-slider');
        const cols = [...slider.querySelectorAll('li.item .ba-row .ba-grid-column')];
        const add = async (column, plugin, sel) => {
          await app.pluginLoader.load($g(column), plugin, '');
          await wait(() => column.querySelector(sel));
          return column.querySelector(sel);
        };
        (await add(cols[0], 'text', '.ba-item-text')).dataset.mtText = 'MT first slide text';
        (await add(cols[1], 'text', '.ba-item-text')).dataset.mtText = 'MT second slide text';
        const button = await add(cols[1], 'button', '.ba-item-button');
        button.querySelector('a').href = '/mt-second-slide';
        if (app.items[button.id].link) app.items[button.id].link.href = '/mt-second-slide';
        // the slider's own settings: autoplay, its height, an overlay on the second slide, a link on the first
        const set = app.items[slider.id];
        Object.assign(set.slideshow, { autoplay: true, delay: 4000, pause: true });
        set.desktop.view.height = 480;
        set.slides[2].desktop.overlay.type = 'color';
        set.slides[2].desktop.overlay.color = 'rgba(255, 0, 0, 0.5)';
        set.slides[1].link.href = '/mt-first-slide';
        return document.querySelectorAll('.ba-item-content-slider').length;
      });
      // the texts typed once Gridbox has set the new elements up (it fills them in after adding them)
      await ed.waitForTimeout(1500);
      await frame.evaluate(() => document.querySelectorAll('[data-mt-text]').forEach((el) => {
        el.querySelector('.content-text').innerHTML = '<p>' + el.dataset.mtText + '</p>';
        el.removeAttribute('data-mt-text');
      }));
      await ed.click('.gridbox-save');
      for (let i = 0; i < 50 && !sql(`SELECT style LIKE '%content-slider%' FROM #__gridbox_pages WHERE id = ${id}`)[0][0]; i++) await ed.waitForTimeout(200);
      check('Gridbox 2: a Content Slider added by its editor and saved', made === 1 && sql(`SELECT style LIKE '%"type":"content-slider"%' FROM #__gridbox_pages WHERE id = ${id}`)[0][0] === 1);
      check('…with its slides\' content', sql(`SELECT params LIKE '%MT second slide text%' AND style LIKE '%"autoplay":true%' FROM #__gridbox_pages WHERE id = ${id}`)[0][0] === 1);
      await ed.context().close();
      // the data of Gridbox 3's half of the test (MT_WRITE_FIXTURE=1)
      if (process.env.MT_WRITE_FIXTURE) {
        const [p, s] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
        fs.writeFileSync(path.join(__dirname, 'fixtures/content-slider-g2.json'), JSON.stringify({ params: p, style: s }));
      }
    }

    const warned = await cpanel();
    check('the control panel warns: ' + (THREE ? 'no longer shown' : 'will stop working in Gridbox 3'),
      warned !== null && (THREE ? /no longer shown/ : /stop working in Gridbox 3/).test(warned.title), JSON.stringify(warned));
    check('…naming the page with a link to its editor', warned !== null && warned.items.some((t) => t === 'Page: ' + TITLE)
      && warned.links.some((h) => h.endsWith('task=gridbox.edit&amp;id=' + id) || h.endsWith('task=gridbox.edit&id=' + id)), JSON.stringify(warned));
    const slides = warned ? warned.slides[warned.items.indexOf('Page: ' + TITLE)] : '';
    check('…with what its slides hold: texts, the button\'s link, the backgrounds, the link of a slide', ['Slide 1', 'MT first slide text', 'Slide 2', 'MT second slide text',
      '/mt-second-slide', 'images/joomla_black.png', 'images/powered_by.png', '/mt-first-slide'].every((t) => slides.includes(t))
      && slides.indexOf('MT first slide text') < slides.indexOf('MT second slide text'), slides);
    check('…' + (THREE ? 'and the button to turn it into a carousel' : 'without a button (no carousel in Gridbox 2)'),
      warned !== null && warned.buttons[warned.items.indexOf('Page: ' + TITLE)] === THREE, JSON.stringify(warned && warned.buttons));
    check('…' + (THREE ? 'and the button to turn all of them' : 'without the button to turn all'), warned !== null && warned.all === THREE);
    // the link opens the page's editor (Gridbox 2's task, opened by MerTools under Gridbox 3)
    const link = await admin.evaluate(() => document.querySelector('.mt-sliders li a').href);
    await admin.goto(link, { waitUntil: 'load', timeout: 90000 });
    check('…which opens the editor of that page', /view=editor/.test(admin.url()) && admin.url().includes('id=' + id), admin.url());

    if (THREE) {
      const css = '/var/www/html/components/com_gridbox/assets/css/storage/style-' + id + '.css';
      const before = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
      const versions = Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id}`)[0][0]);
      cli('user:add', '--username=' + MANAGER, '--name=MerTools slider test', '--password=' + MANAGER_PASS, '--email=' + MANAGER + '@example.invalid', '--usergroup=Administrator');
      const mid = Number(sql(`SELECT id FROM #__users WHERE username = '${MANAGER}'`)[0][0]);
      const manager = await (await admin.context().browser().newContext({ viewport: { width: 1440, height: 900 } })).newPage();
      await manager.goto(ADMIN);
      await manager.fill('#mod-login-username', MANAGER);
      await manager.fill('#mod-login-password', MANAGER_PASS);
      await Promise.all([manager.waitForNavigation(), manager.click('#btn-login-submit')]);
      // the button clicked by the Administrator: the messages
      const convert = async () => {
        await manager.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
        await Promise.all([manager.waitForNavigation(), manager.click('.mt-sliders li form button')]);
        return manager.evaluate(() => [...document.querySelectorAll('joomla-alert, .alert-message')].map((a) => a.textContent.replace(/\s+/g, ' ').trim()).join(' | '));
      };
      const untouched = () => { const [p, s] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
        return p === before[0] && s === before[1] && Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id}`)[0][0]) === versions; };
      // the page's own rule: Edit refused to Administrators on this page (its permissions in Gridbox; the entry made
      // by Gridbox 3 when its editor opened the page, else one under the root for the test)
      // denyEdit(page) gives the function that puts its permissions back
      const denyEdit = (pid) => {
        const deny = '{"core.edit":{"7":0}}';
        const [asset] = sql(`SELECT id, rules FROM #__assets WHERE name = 'com_gridbox.page.${pid}'`);
        if (asset) {
          sql(`UPDATE #__assets SET rules = ${q(deny)} WHERE id = ${asset[0]}`);
          return () => sql(`UPDATE #__assets SET rules = ${q(asset[1])} WHERE id = ${asset[0]}`);
        }
        const rootRgt = Number(sql('SELECT rgt FROM #__assets WHERE id = 1')[0][0]);
        sql('UPDATE #__assets SET rgt = rgt + 2 WHERE id = 1');
        sql(`INSERT INTO #__assets (parent_id, lft, rgt, level, name, title, rules) VALUES (1, ${rootRgt}, ${rootRgt + 1}, 1, 'com_gridbox.page.${pid}', ${q(TITLE)}, ${q(deny)})`);
        return () => {
          sql(`DELETE FROM #__assets WHERE name = 'com_gridbox.page.${pid}' AND lft = ${rootRgt}`);
          sql(`UPDATE #__assets SET rgt = ${rootRgt} WHERE id = 1 AND rgt = ${rootRgt + 2}`);
        };
      };
      let refused;
      const allow = denyEdit(id);
      try {
        refused = await convert();
      } finally {
        allow();
      }
      check('Gridbox 3: an Administrator whom the page\'s permissions refuse Edit: nothing done', /permission/i.test(refused) && untouched(), refused);
      // the page open in Gridbox's editor, also by the same user (in another tab): its save would undo the carousel
      sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`);
      sql(`INSERT INTO #__mertools_locks (lock_key, page_id, user_id, user_name, tab, since, seen, active)
        VALUES ('page:${id}', ${id}, ${mid}, 'MerTools slider test', 'mt-test', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())`);
      const locked = await convert();
      sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`);
      check('…the page open in the editor by the same user: nothing done', /open in Gridbox's editor/.test(locked) && untouched(), locked);
      const messages = await convert();
      check('turned into a carousel: the message, with what it could not keep (the slide\'s link, the fade)', /Content Carousels: 1/.test(messages)
        && /links of whole slides/.test(messages) && /effect of the change of slides/.test(messages), messages);
      const [params, style] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
      const items = JSON.parse(style);
      const car = Object.entries(items).filter(([, v]) => v.type === 'content-carousel');
      check('…its HTML and settings: a carousel, no slider', car.length === 1 && !params.includes('content-slider') && !style.includes('content-slider')
        && params.includes('ba-item-content-carousel'), String(car.length));
      check('…its settings from the slider\'s', car.length === 1 && car[0][1].desktop.view.height === 480 && car[0][1].desktop.slideset.autoplay === true
        && car[0][1].desktop.slideset.delay === 4000 && car[0][1].desktop.slideset.pause === true, JSON.stringify(car[0] && car[0][1].desktop.slideset));
      const version = sql(`SELECT title, html, items FROM #__gridbox_pages_versions WHERE page_id = ${id} ORDER BY id DESC LIMIT 1`)[0];
      check('…the page as it was kept as a version of Gridbox\'s', Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id}`)[0][0]) === versions + 1
        && /^MerTools: Content Slider /.test(version[0]) && version[1] === before[0] && version[2] === before[1], version && version[0]);
      check('…its stylesheet removed (Gridbox makes it again)', root(`test -e ${css} && echo yes || echo no`).trim() === 'no');
      check('…and the warning gone', (await cpanel()) === null);

      // the page shown by Gridbox 3: the carousel with the slides' content, backgrounds and overlay, its arrows working
      const guest = await (await admin.context().browser().newContext({ viewport: { width: 1440, height: 900 } })).newPage();
      guest.on('pageerror', (e) => check('no script error on the page', false, e.message));
      await guest.goto(URL_ + '/index.php?option=com_gridbox&view=page&id=' + id, { waitUntil: 'load' });
      await guest.waitForTimeout(1000);
      const shown = await guest.evaluate(() => {
        const car = document.querySelector('.ba-item-content-carousel');
        const sections = car ? [...car.querySelectorAll('.ba-carousel-item > .ba-wrapper > .ba-section')] : [];
        return car && { slides: sections.length, texts: sections.map((s) => s.textContent.replace(/\s+/g, ' ').trim()),
          bg: sections.map((s) => getComputedStyle(s).backgroundImage), overlay: sections.map((s) => getComputedStyle(s.querySelector(':scope > .ba-overlay')).backgroundColor),
          height: getComputedStyle(car.querySelector('.ba-carousel-track')).minHeight, dots: car.querySelectorAll('.ba-carousel-dots button').length,
          active: car.querySelector('.ba-carousel-dots button.active')?.dataset.ind };
      });
      check('the page shows the carousel with both slides\' content in order', shown && shown.slides === 2 && /MT first slide text/.test(shown.texts[0])
        && /MT second slide text/.test(shown.texts[1]), JSON.stringify(shown));
      check('…the slides\' backgrounds and the second one\'s overlay', shown && /joomla_black\.png/.test(shown.bg[0]) && /powered_by\.png/.test(shown.bg[1])
        && shown.overlay[1] === 'rgba(255, 0, 0, 0.5)', JSON.stringify(shown && [shown.bg, shown.overlay]));
      check('…its height and dots', shown && shown.height === '480px' && shown.dots === 2, JSON.stringify(shown && [shown.height, shown.dots]));
      check('…its stylesheet made again by Gridbox', root(`test -e ${css} && echo yes || echo no`).trim() === 'yes');
      await guest.click('.ba-item-content-carousel .ba-nav-next');
      await guest.waitForTimeout(1200);
      const active = await guest.evaluate(() => document.querySelector('.ba-item-content-carousel .ba-carousel-dots button.active')?.dataset.ind);
      check('…its arrow shows the next slide', shown && shown.active === '1' && active === '2', JSON.stringify([shown && shown.active, active]));
      await guest.context().close();

      // Gridbox 3's editor: the carousel, its slides' sections and content, kept by a save
      const ed = await editor(await login('light'), id);
      const frame = ed.frames().find((f) => f.name() === 'editor-iframe');
      const inEditor = await frame.evaluate(() => {
        const car = document.querySelector('.ba-item-content-carousel');
        return car && { type: app.items[car.id]?.type, sections: [...car.querySelectorAll('.ba-section')].map((s) => app.items[s.id]?.type),
          text: car.textContent.includes('MT second slide text') };
      });
      check('the editor shows the carousel, its slides\' sections with their settings', inEditor && inEditor.type === 'content-carousel'
        && inEditor.sections.join() === 'section,section' && inEditor.text, JSON.stringify(inEditor));
      await ed.click('.gridbox-save');
      await ed.waitForTimeout(5000);
      const saved = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
      const savedItems = JSON.parse(saved[1]);
      check('…and a save in it keeps them', saved[0].includes('MT first slide text') && saved[0].includes('MT second slide text')
        && Object.values(savedItems).filter((v) => v.type === 'content-carousel').length === 1
        && Object.values(savedItems).filter((v) => v.type === 'section' && v.desktop?.['background-states']?.default?.image === 'images/powered_by.png').length === 1);
      await ed.context().close();

      // a slider left as it came from Gridbox 2: Gridbox 3's first save of the page drops it for good, the warning with it
      sql(`UPDATE #__gridbox_pages SET params = ${q(before[0])}, style = ${q(before[1])} WHERE id = ${id}`);
      check('the slider back: the warning back', (await cpanel()) !== null);
      // "Turn all" by the Administrator: every page's sliders at once, a page open in the editor and one the
      // page's permissions refuse left as they were
      const copy = (n) => {
        sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
          meta_description, meta_keywords, share_description, schema_markup, robots) SELECT ${q(TITLE + ' ' + n)}, theme, params, style, fonts, 'mt-content-slider-test-${n}',
          '', 0, 1, 1, '', '*', NOW(), '', '', '', '', '' FROM #__gridbox_pages WHERE id = ${id}`);
        return Number(sql(`SELECT MAX(id) FROM #__gridbox_pages WHERE title = ${q(TITLE + ' ' + n)}`)[0][0]);
      };
      const id2 = copy(2);
      const id3 = copy(3);
      const id4 = copy(4);
      const ours = [id, id2, id3, id4].join();
      // pages of the site's own with a slider would be turned too: not on a site the test does not own
      const foreign = Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages WHERE style LIKE '%content-slider%' AND page_category <> 'trashed' AND id NOT IN (${ours})`)[0][0]);
      if (foreign) throw new Error(foreign + ' other pages of the site have a Content Slider: "Turn all" would change them');
      const keep = Number(sql(`SELECT COALESCE(MAX(id), 0) FROM #__gridbox_pages_versions`)[0][0]);
      const v4 = Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id4}`)[0][0]);
      const page4 = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id4}`)[0];
      sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`); // left by the editor opened above
      sql(`INSERT INTO #__mertools_locks (lock_key, page_id, user_id, user_name, tab, since, seen, active)
        VALUES ('page:${id3}', ${id3}, ${mid}, 'MerTools slider test', 'mt-test', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())`);
      const allow4 = denyEdit(id4);
      let all;
      try {
        await manager.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
        await Promise.all([manager.waitForNavigation(), manager.click('.mt-sliders > form button')]);
        all = await manager.evaluate(() => [...document.querySelectorAll('joomla-alert, .alert-message')].map((a) => a.textContent.replace(/\s+/g, ' ').trim()).join(' | '));
      } finally {
        allow4();
        sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id3}'`);
      }
      await manager.context().close();
      const [p4, s4] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id4}`)[0];
      const has = (pid) => sql(`SELECT style LIKE '%"type":"content-carousel"%' AND style NOT LIKE '%content-slider%' FROM #__gridbox_pages WHERE id = ${pid}`)[0][0] === 1;
      check('"Turn all" by an Administrator: both pages turned, the one open in the editor and the one refused left', has(id) && has(id2) && !has(id3) && !has(id4)
        && /Pages changed: 2, sliders turned into Content Carousels: 2/.test(all) && /Pages left as they were: 2/.test(all), all);
      check('…the refused page untouched, no version of it', p4 === page4[0] && s4 === page4[1]
        && Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id4}`)[0][0]) === v4);
      const left = await cpanel();
      check('…only the pages left still listed', left !== null && left.items.join() === ['Page: ' + TITLE + ' 3', 'Page: ' + TITLE + ' 4'].join(), JSON.stringify(left && left.items));
      sql(`DELETE FROM #__gridbox_pages_versions WHERE id > ${keep} AND page_id IN (${ours})`);
      sql(`DELETE FROM #__gridbox_pages WHERE id IN (${id2}, ${id3}, ${id4})`);
      sql(`UPDATE #__gridbox_pages SET params = ${q(before[0])}, style = ${q(before[1])} WHERE id = ${id}`);
      const ed2 = await editor(await login('light'), id);
      await ed2.click('.gridbox-save');
      for (let i = 0; i < 50 && sql(`SELECT style LIKE '%content-slider%' FROM #__gridbox_pages WHERE id = ${id}`)[0][0]; i++) await ed2.waitForTimeout(200);
      check('Gridbox 3: the page saved in its editor has no slider left', sql(`SELECT style LIKE '%content-slider%' OR params LIKE '%content-slider%' FROM #__gridbox_pages WHERE id = ${id}`)[0][0] === 0);
      await ed2.context().close();
      check('…and the warning is gone', (await cpanel()) === null);
    } else {
      // a page in the trash is not a place to rebuild
      sql(`UPDATE #__gridbox_pages SET page_category = 'trashed' WHERE id = ${id}`);
      check('Gridbox 2: a page in the trash not named', (await cpanel()) === null);
    }

    // the dark Gridbox panel: Gridbox 3 has its own (the setting not offered, MerTools' boxes dark however it is set), Gridbox 2 has the setting
    await admin.goto(ADMIN + 'index.php?option=com_mertools&view=page&page=config', { waitUntil: 'load' });
    const field = await admin.locator('[name="jform[params][list_dark]"]').count();
    check('setting "Dark Gridbox panel" ' + (THREE ? 'not offered on Gridbox 3' : 'offered on Gridbox 2'), THREE ? field === 0 : field > 0, String(field));
    sql(`UPDATE #__extensions SET params = JSON_SET(params, '$.list_dark', '0') WHERE ${PLUGIN}`);
    root('rm -f /var/www/html/media/mertools-admin/gridbox-dark-*.css');
    const dark = await login('dark');
    await dark.goto(ADMIN + 'index.php?option=com_gridbox', { waitUntil: 'load' });
    const sheet = await dark.locator('link[href*="/media/mertools-admin/gridbox-dark-"]').count();
    check('the setting off: ' + (THREE ? 'MerTools\' boxes dark on Gridbox 3 anyway' : 'no dark twin on Gridbox 2'), THREE ? sheet === 1 : sheet === 0, String(sheet));
    await dark.context().close();
  } finally {
    sql(`UPDATE #__extensions SET params = ${q(params)} WHERE ${PLUGIN}`);
    sql(`DELETE FROM #__gridbox_pages_versions WHERE page_id IN (SELECT id FROM #__gridbox_pages WHERE title LIKE ${q(TITLE + '%')})`);
    sql(`DELETE FROM #__gridbox_pages WHERE title LIKE ${q(TITLE + '%')}`);
    if (added) sql("DELETE FROM #__gridbox_plugins WHERE title = 'ba-content-slider'");
    if (sql(`SELECT COUNT(*) FROM #__users WHERE username = '${MANAGER}'`)[0][0]) {
      try { sql(`DELETE FROM #__mertools_locks WHERE user_id = (SELECT id FROM #__users WHERE username = '${MANAGER}')`); } catch (e) { /* no lock table */ }
      cli('user:delete', '--username=' + MANAGER);
    }
  }
});
