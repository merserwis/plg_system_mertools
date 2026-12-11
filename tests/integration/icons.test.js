/**
 * Gridbox 2's icon fonts under Gridbox 3 (Feature/IconPacks, com_mertools ContentIcons): a copy of a page of the
 * site with icons of Gridbox 2 (Font Awesome, Flaticon) as the test page.
 *  - the site with the fonts gone from the server: their stylesheet taken from MerTools' copy, the font loaded;
 *  - the control panel lists the page with its icons, the page's button turns them into SVG (refused while the page
 *    is open in the editor), kept first in Gridbox's Versions, its stylesheet removed; the page and Gridbox 3's
 *    editor show the icons as SVG, nothing of the fonts left in the page's elements;
 *  - the editor's window of icons: the packs' tabs, an icon of Flaticon picked for a new Icon element lands in the
 *    page as that SVG, through its row in Gridbox's library (made once);
 *  - Turn all: the other pages to look at moved to the trash for it and back after (the site's own pages untouched).
 * Run (Gridbox 3): MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/icons.test.js
 */
const { execFileSync } = require('child_process');
const { run, check, cli, sql, install, C, URL_, ADMIN } = require('./lib');

const TITLE = 'MT icons test';
const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const root = (cmd) => execFileSync('docker', ['exec', C, 'sh', '-c', cmd], { encoding: 'utf8' });
const LOOK = "(params REGEXP '(fa[srlb]? fa-|flaticon-)[a-z0-9]|data-icon=\"zmdi zmdi-[a-z0-9]' OR style REGEXP '\"(fa[srlb]? fa-|zmdi zmdi-)[a-z0-9]|\"flaticon-[a-z0-9-]+[ \"]') AND page_category <> 'trashed'";
const FONTS = '/var/www/html/templates/gridbox/library/icons';
// the other pages' categories while they are in the trash for Turn all, on disk: a run stopped by a signal (or
// killed) puts them back at once (or the next run does), with the font's folder
const SAVED = require('path').join(__dirname, '.icons-test-trashed-' + C + '.json');
const fs = require('fs');
const crypto = require('crypto');
const MANAGER = 'mtic' + crypto.randomBytes(3).toString('hex');
const MANAGER_PASS = crypto.randomBytes(12).toString('hex');
const putBack = () => {
  if (fs.existsSync(SAVED)) {
    for (const [pid, cat] of JSON.parse(fs.readFileSync(SAVED, 'utf8'))) sql(`UPDATE #__gridbox_pages SET page_category = ${q(cat)} WHERE id = ${pid} AND page_category = 'trashed'`);
    fs.unlinkSync(SAVED);
  }
  root(`[ -d ${FONTS}/outline.mt-off ] && [ ! -e ${FONTS}/outline ] && mv ${FONTS}/outline.mt-off ${FONTS}/outline || true`);
};
for (const signal of ['SIGINT', 'SIGTERM']) process.once(signal, () => { putBack(); process.exit(130); });

if (!/^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0])) {
  console.log('Gridbox 3 only');
  process.exit(1);
}

run(async ({ login, editor, uid }) => {
  putBack();
  sql(`DELETE FROM #__gridbox_pages WHERE title = ${q(TITLE)}`);
  const source = sql(`SELECT id FROM #__gridbox_pages WHERE params LIKE '%class="flaticon-%' AND params REGEXP 'class="fa[srb] fa-' AND ${LOOK} ORDER BY id LIMIT 1`)[0];
  if (!source) throw new Error('no page of the site with icons of Font Awesome and Flaticon to copy');
  sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
    meta_description, meta_keywords, share_description, schema_markup, robots) SELECT ${q(TITLE)}, theme, params, style, fonts, 'mt-icons-test', '', 0, 1, 1, '', '*', NOW(),
    '', '', '', '', '' FROM #__gridbox_pages WHERE id = ${source[0]}`);
  const id = Number(sql(`SELECT MAX(id) FROM #__gridbox_pages WHERE title = ${q(TITLE)}`)[0][0]);
  const libraryRows = () => sql("SELECT id, title FROM #__gridbox_custom_user_icons WHERE title LIKE 'flaticon-%.svg' AND `group` = 'gridbox-svg-icon'");
  const rowsBefore = libraryRows().map((r) => r[0]);
  const admin = await login('light');
  const created = [];
  try {
    await install(admin);
    const page = await (await admin.context().browser().newContext({ viewport: { width: 1400, height: 900 } })).newPage();
    const view = async () => {
      await page.goto(URL_ + '/index.php?option=com_gridbox&view=page&id=' + id, { waitUntil: 'networkidle' });
      return page.evaluate(() => ({
        old: document.querySelectorAll('.ba-item i[class*="flaticon-"], .ba-item i[class*="fa-"]').length,
        svg: [...document.querySelectorAll('.ba-item-icon svg, .ba-item-icon-list svg')].filter((s) => s.getBoundingClientRect().width > 0 && s.getBoundingClientRect().height > 0).length,
        sheets: [...document.querySelectorAll('link[href*="icons/"]')].map((l) => l.getAttribute('href')),
      }));
    };

    // the site with Flaticon's files gone: MerTools' copy of its stylesheet, the font loaded from it
    root(`mv ${FONTS}/outline ${FONTS}/outline.mt-off`);
    try {
      await page.goto(URL_ + '/index.php?option=com_gridbox&view=page&id=' + id, { waitUntil: 'networkidle' });
      const font = await page.evaluate(async () => {
        await document.fonts.ready;
        return { sheets: [...document.querySelectorAll('link[href*="icons/"]')].map((l) => l.getAttribute('href')),
          loaded: [...document.fonts].some((f) => f.family.replace(/"/g, '') === 'ba-outline' && f.status === 'loaded') };
      });
      check('fonts gone: Flaticon\'s stylesheet from MerTools\' copy, its font loaded', font.sheets.some((h) => h.includes('/media/plg_system_mertools/icons/outline/flaticon.css'))
        && !font.sheets.some((h) => h.includes('templates/gridbox/library/icons/outline/')) && font.loaded, JSON.stringify(font));
      check('…Font Awesome\'s, still on the server, as Gridbox links it', font.sheets.some((h) => h.includes('templates/gridbox/library/icons/fontawesome/fontawesome.css')), JSON.stringify(font.sheets));
    } finally {
      root(`mv ${FONTS}/outline.mt-off ${FONTS}/outline`);
    }

    // Gridbox 3's editor, before the icons are turned: Font Awesome and Flaticon from MerTools' copy, their glyphs drawn
    {
      const ed0 = await editor(await login('light'), id);
      const frame0 = ed0.frames().find((f) => f.name() === 'editor-iframe');
      await ed0.waitForTimeout(1500);
      const old = await frame0.evaluate(async () => {
        await document.fonts.ready;
        const i = document.querySelector('.ba-item-icon i[class*="flaticon-"]');
        return { sheets: [...document.querySelectorAll('link[href*="plg_system_mertools/icons/"]')].map((l) => l.getAttribute('href').replace(/\?.*/, '')),
          fonts: [...document.fonts].filter((f) => f.status === 'loaded').map((f) => f.family.replace(/"/g, '')),
          glyph: i ? getComputedStyle(i, '::before').content : '' };
      });
      check('the editor before: Font Awesome\'s and Flaticon\'s stylesheets from MerTools\' copy, their fonts loaded',
        old.sheets.some((h) => h.endsWith('icons/fontawesome/fontawesome.css')) && old.sheets.some((h) => h.endsWith('icons/outline/flaticon.css'))
        && old.fonts.includes('ba-outline') && old.fonts.includes('Font Awesome 5 Free') && old.glyph.length > 2, JSON.stringify(old));
      await ed0.context().close();
      sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`);
    }

    // the control panel
    const cpanel = async (who = admin) => {
      await who.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
      return who.evaluate(() => {
        const box = document.querySelector('.mt-icons');
        return box && { items: [...box.querySelectorAll(':scope > ul > li')].map((li) => li.textContent.replace(/\s+/g, ' ').trim()), all: !!box.querySelector(':scope > form button') };
      });
    };
    const listed = await cpanel();
    const line = listed && listed.items.find((t) => t.startsWith(TITLE + ' '));
    const count = line ? Number((/icons: (\d+)/.exec(line) || [])[1]) : 0;
    check('the control panel lists the page with its icons, and Turn all', !!line && count > 0 && listed.all, JSON.stringify(listed));

    const before = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
    const versions = Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id}`)[0][0]);
    const convert = async () => {
      await admin.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
      const form = admin.locator('.mt-icons li', { hasText: TITLE }).locator('form button');
      await Promise.all([admin.waitForNavigation(), form.click()]);
      return admin.evaluate(() => [...document.querySelectorAll('joomla-alert, .alert-message')].map((a) => a.textContent.replace(/\s+/g, ' ').trim()).join(' | '));
    };
    // an Administrator whom the page's own permissions refuse Edit (the rule as in content-slider.test.js)
    cli('user:add', '--username=' + MANAGER, '--name=MerTools icons test', '--password=' + MANAGER_PASS, '--email=' + MANAGER + '@example.invalid', '--usergroup=Administrator');
    const manager = await (await admin.context().browser().newContext({ viewport: { width: 1440, height: 900 } })).newPage();
    await manager.goto(ADMIN);
    await manager.fill('#mod-login-username', MANAGER);
    await manager.fill('#mod-login-password', MANAGER_PASS);
    await Promise.all([manager.waitForNavigation(), manager.click('#btn-login-submit')]);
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
    const allow = denyEdit(id);
    let refused;
    try {
      await manager.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
      await Promise.all([manager.waitForNavigation(), manager.locator('.mt-icons li', { hasText: TITLE }).locator('form button').click()]);
      refused = await manager.evaluate(() => [...document.querySelectorAll('joomla-alert, .alert-message')].map((a) => a.textContent.replace(/\s+/g, ' ').trim()).join(' | '));
    } finally {
      allow();
    }
    const [pr, sr] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
    check('an Administrator whom the page\'s permissions refuse Edit: nothing done, no version', /permission/i.test(refused) && pr === before[0] && sr === before[1]
      && Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id}`)[0][0]) === versions, refused);

    sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`);
    sql(`INSERT INTO #__mertools_locks (lock_key, page_id, user_id, user_name, tab, since, seen, active)
      VALUES ('page:${id}', ${id}, ${uid}, 'MerTools icons test', 'mt-test', UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())`);
    const locked = await convert();
    sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`);
    const [p0, s0] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
    check('the page open in the editor: nothing done', /open in Gridbox's editor/.test(locked) && p0 === before[0] && s0 === before[1], locked);

    const done = await convert();
    check('turned: the message with the icons and the version', new RegExp('Icons turned into SVG: ' + count + '\\b').test(done) && /MerTools: SVG icons /.test(done), done);
    const [params, style] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id}`)[0];
    const user = params.replace(/<div class="ba-edit-item">[\s\S]*?<\/div>/g, '');
    check('…no icon of Font Awesome or Flaticon left in the page\'s HTML', !/<i\b[^>]*class="[^"]*(fa[srlb]? fa-|flaticon-)/.test(user) && /<svg xmlns="http:\/\/www.w3.org\/2000\/svg" viewBox="0 0 \d+ 512"/.test(params));
    const items = JSON.parse(style);
    const svgs = JSON.stringify(items).match(/"name":"(fas|far|fab)-fa-[a-z0-9-]+\.svg"|"name":"flaticon-[a-z0-9-]+\.svg"/g) || [];
    const icon = Object.values(items).find((v) => v.type === 'icon');
    check('…the settings: SVG of the icons, the Icon element\'s too, no class of the fonts left', svgs.length > 0 && icon && /^flaticon-/.test(icon.svg && icon.svg.name)
      && !/"(fa[srlb]? fa-[a-z0-9]|flaticon-[a-z0-9-]+[ "])/.test(style), svgs.length + ' ' + JSON.stringify(icon && icon.svg && icon.svg.name));
    const version = sql(`SELECT title, html, items FROM #__gridbox_pages_versions WHERE page_id = ${id} ORDER BY id DESC LIMIT 1`)[0];
    check('…the page as it was kept in Gridbox\'s Versions', Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id}`)[0][0]) === versions + 1
      && /^MerTools: SVG icons /.test(version[0]) && version[1] === before[0] && version[2] === before[1], version && version[0]);
    check('…its stylesheet removed (Gridbox makes it again)', root(`test -e /var/www/html/components/com_gridbox/assets/css/storage/style-${id}.css && echo yes || echo no`).trim() === 'no');
    const after = await view();
    check('the page shows the icons as SVG, none of the fonts\' left', after.old === 0 && after.svg >= 3, JSON.stringify(after));
    check('…and is no longer listed', !((await cpanel()) || { items: [] }).items.some((t) => t.startsWith(TITLE + ' ')));

    // Gridbox 3's editor: the icons there as SVG
    const ed = await editor(await login('light'), id);
    const frame = ed.frames().find((f) => f.name() === 'editor-iframe');
    await ed.waitForTimeout(1500);
    const inEditor = await frame.evaluate(() => [...document.querySelectorAll('.ba-item-icon .ba-icon-wrapper svg')].filter((s) => s.getBoundingClientRect().width > 0).length);
    check('the editor shows the Icon elements\' SVG', inEditor >= 1, String(inEditor));

    // the window of icons, as the Icon element of the left panel opens it: a new Icon element with Flaticon's "add"
    const ids = await frame.evaluate(() => [...document.querySelectorAll('.ba-item-icon')].map((el) => el.id));
    const iconsIn = ids.length;
    // the column the element goes into, as its Add New Plugin sets it
    await frame.evaluate(() => { top.EditItem.addTarget = $g('.ba-grid-column').filter((i, el) => !el.closest('header, footer')).first()[0]; });
    await ed.evaluate(() => { uploadMode = 'itemIcon'; checkIframe($g('#icon-upload-dialog'), 'icons'); });
    const win = await (await ed.waitForSelector('#icon-upload-dialog iframe')).contentFrame();
    await win.waitForSelector('.mt-icon-tabs button');
    const tabs = await win.evaluate(() => [...document.querySelectorAll('.mt-icon-tabs button')].map((b) => b.textContent));
    check('the window of icons: the packs\' tabs after My icons', JSON.stringify(tabs) === JSON.stringify(['My icons', 'Font Awesome Solid', 'Font Awesome Regular', 'Font Awesome Brands', 'Flaticon', 'Material']), JSON.stringify(tabs));
    await win.click('.mt-icon-tabs button:has-text("Flaticon")');
    await win.waitForSelector('.mt-icon[data-name="flaticon-add.svg"]');
    const shown = await win.evaluate(() => ({ cards: document.querySelectorAll('.mt-icon-pane .mt-icon').length, own: getComputedStyle(document.querySelector('.ba-icon-library > .ba-modal-content:not(.mt-icon-pane)')).display === 'none' }));
    check('…Flaticon\'s tab: its icons, Gridbox\'s own grid hidden', shown.cards === 379 && shown.own === true, JSON.stringify(shown));
    await win.fill('input.filter-search', 'add-');
    await ed.waitForTimeout(400);
    const found = await win.evaluate(() => [...document.querySelectorAll('.mt-icon-pane .mt-icon')].filter((c) => getComputedStyle(c).display !== 'none').map((c) => c.title));
    check('…the search filters the tab', found.length > 0 && found.every((t) => t.includes('add-')), JSON.stringify(found));
    // an icon of the site's own uploaded under the same name: not taken for the pack's
    sql(`INSERT INTO #__gridbox_custom_user_icons (title, \`group\`, path, svg_path) VALUES ('flaticon-add-2.svg', 'gridbox-svg-icon', 'gridbox-svg-icon',
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/></svg>')`);
    const own = Number(sql("SELECT MAX(id) FROM #__gridbox_custom_user_icons WHERE title = 'flaticon-add-2.svg'")[0][0]);
    await win.click('.mt-icon[data-name="flaticon-add-2.svg"]');
    await frame.waitForFunction((n) => document.querySelectorAll('.ba-item-icon').length > n, iconsIn, { timeout: 30000 });
    const added = await frame.evaluate((old) => { const el = [...document.querySelectorAll('.ba-item-icon')].find((e) => !old.includes(e.id)); const s = el.querySelector('svg');
      return { svg: s ? s.outerHTML : '', name: app.items[el.id] && app.items[el.id].svg && app.items[el.id].svg.name }; }, ids);
    const rows = libraryRows();
    const row = rows.find((r) => r[1] === 'flaticon-add-2.svg' && Number(r[0]) !== own);
    check('…a picked icon: a new Icon element with its SVG', /viewBox="0 0 512 512"/.test(added.svg) && added.name === 'flaticon-add-2.svg', JSON.stringify(added));
    check('…through its row in Gridbox\'s library', !!row, JSON.stringify(rows));
    // picked again: the same row
    await ed.evaluate(() => { uploadMode = 'itemIcon'; checkIframe($g('#icon-upload-dialog'), 'icons'); });
    await win.waitForSelector('.mt-icon-tabs button');
    await win.click('.mt-icon-tabs button:has-text("Flaticon")');
    await win.click('.mt-icon[data-name="flaticon-add-2.svg"]');
    await frame.waitForFunction((n) => document.querySelectorAll('.ba-item-icon').length > n + 1, iconsIn, { timeout: 30000 });
    check('…picked again: the same row, no second one (the uploaded one with the name beside it)', libraryRows().filter((r) => r[1] === 'flaticon-add-2.svg').length === 2);
    // the request refused without the token and to a guest
    const bad = await page.evaluate(async (u) => (await fetch(u + '/index.php?mertools_icons=pack&pack=flaticon')).status, URL_);
    check('the packs\' request refused without the token', bad === 403, String(bad));
    await ed.context().close();
    sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`);

    // Turn all: the test page again with its icons of Gridbox 2, the site's other pages to look at out of the way
    sql(`UPDATE #__gridbox_pages SET params = ${q(before[0])}, style = ${q(before[1])} WHERE id = ${id}`);
    const others = sql(`SELECT id, page_category FROM #__gridbox_pages WHERE ${LOOK} AND id <> ${id}`);
    fs.writeFileSync(SAVED, JSON.stringify(others));
    for (const [pid] of others) sql(`UPDATE #__gridbox_pages SET page_category = 'trashed' WHERE id = ${pid}`);
    // a copy of the page whose permissions refuse the Administrator Edit, and a page with Material's icon only in
    // Gridbox 2's Icon element (its class in the HTML, with the editor's toolbar of Material's classes beside it)
    const copy = (n, params, style) => {
      sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
        meta_description, meta_keywords, share_description, schema_markup, robots) SELECT ${q(TITLE + ' ' + n)}, theme, ${params}, ${style}, fonts, 'mt-icons-test-${n}', '', 0, 1, 1, '', '*', NOW(),
        '', '', '', '', '' FROM #__gridbox_pages WHERE id = ${id}`);
      return Number(sql(`SELECT MAX(id) FROM #__gridbox_pages WHERE title = ${q(TITLE + ' ' + n)}`)[0][0]);
    };
    const id2 = copy(2, 'params', 'style');
    const id3 = copy(3, q('<div class="ba-section" id="item-1"><div class="ba-edit-item"><span class="ba-edit-wrapper"><i class="zmdi zmdi-edit edit-item"></i></span></div>'
      + '<div class="ba-item-icon ba-item" id="item-2"><div class="ba-icon-wrapper"><i class="zmdi zmdi-quote ba-btn-transition" data-icon="zmdi zmdi-quote"></i></div></div></div>'),
      q('{"item-2":{"type":"icon","desktop":{"icon":{"size":48}}}}'));
    created.push(id2, id3);
    const page2 = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id2}`)[0];
    const allow2 = denyEdit(id2);
    let all;
    try {
      await manager.goto(ADMIN + 'index.php?option=com_mertools', { waitUntil: 'load' });
      await Promise.all([manager.waitForNavigation(), manager.click('.mt-icons > form button')]);
      all = await manager.evaluate(() => [...document.querySelectorAll('joomla-alert, .alert-message')].map((a) => a.textContent.replace(/\s+/g, ' ').trim()).join(' | '));
    } finally {
      allow2();
    }
    await manager.context().close();
    check('Turn all by an Administrator: the page and the one with Material changed, the refused one left', new RegExp('Pages changed: 2, icons turned into SVG: ' + (count + 1) + '\\b').test(all)
      && /Pages left as they were: 1/.test(all)
      && !/<i\b[^>]*class="[^"]*(fa[srlb]? fa-|flaticon-)/.test(sql(`SELECT params FROM #__gridbox_pages WHERE id = ${id}`)[0][0].replace(/<div class="ba-edit-item">[\s\S]*?<\/div>/g, '')), all);
    const [p3, s3] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id3}`)[0];
    check('…Material\'s Icon element: its SVG with its other class, no data-icon, the toolbar as it was', /<svg class="ba-btn-transition" xmlns=/.test(p3) && !p3.includes('data-icon')
      && p3.includes('<i class="zmdi zmdi-edit edit-item"></i>') && JSON.parse(s3)['item-2'].svg.name === 'zmdi-quote.svg', p3);
    const [p2, s2] = sql(`SELECT params, style FROM #__gridbox_pages WHERE id = ${id2}`)[0];
    check('…the refused page untouched, no version of it', p2 === page2[0] && s2 === page2[1]
      && Number(sql(`SELECT COUNT(*) FROM #__gridbox_pages_versions WHERE page_id = ${id2}`)[0][0]) === 0);
  } finally {
    putBack();
    for (const pid of [id, ...created]) {
      sql(`DELETE FROM #__gridbox_pages_versions WHERE page_id = ${pid}`);
      sql(`DELETE FROM #__gridbox_pages WHERE id = ${pid}`);
      root(`rm -f /var/www/html/components/com_gridbox/assets/css/storage/style-${pid}.css`);
    }
    if (sql(`SELECT COUNT(*) FROM #__users WHERE username = '${MANAGER}'`)[0][0]) {
      sql(`DELETE FROM #__mertools_locks WHERE user_id = (SELECT id FROM #__users WHERE username = '${MANAGER}')`);
      cli('user:delete', '--username=' + MANAGER);
    }
    const made = libraryRows().map((r) => r[0]).filter((r) => !rowsBefore.includes(r));
    if (made.length) sql(`DELETE FROM #__gridbox_custom_user_icons WHERE id IN (${made.join(',')})`);
  }
});
