/**
 * Integration test of the export and import of a layout (the editor's left bar), on the docker Joomla + Gridbox: the
 * sections of a page with pictures downloaded as a .gridbox-layout.json file; its pictures given new paths (as on a
 * site that has none of them) and the file imported into a new blog post: the same sections, columns and modules
 * with the same settings and new ids, the pictures written under images/ and the page pointing at them, Gridbox's
 * library without the row the layout passed through. Imported again into the post, now with content: its sections
 * kept, one undo takes all of the import back. Saved, the post's page shows the pictures. An Overlay Section added
 * and the post exported: its window in the file and, imported, on the page. A file of another kind refused. The
 * post, the pictures and the file removed afterwards.
 *
 *   node tests/integration/layout-export.test.js [--install]
 */
'use strict';
const fs = require('fs');
const path = require('path');
const { check, sql, run, install, C, URL_ } = require('./lib');
const { execFileSync } = require('child_process');

// a page with pictures and columns: on Gridbox 3 the copy of a merserwis.pl page, on Gridbox 2 a post with a picture
// (the largest page of the site, with pictures first; on the copy of Gridbox 2 the post with a picture has a broken page)
const SRC = Number(sql("SELECT id FROM #__gridbox_pages WHERE page_category <> 'trashed' AND LENGTH(style) > 1000 ORDER BY params LIKE '%ba-item-image%' DESC, LENGTH(params) DESC LIMIT 1")[0][0]);
const BLOG = sql("SELECT id, (SELECT theme FROM #__gridbox_pages WHERE id = " + SRC + ") FROM #__gridbox_app WHERE type = 'blog' ORDER BY id LIMIT 1")[0];
const STAMP = Date.now();
const DIR = 'images/mt-layout-test-' + STAMP;
const OUT = path.join(process.env.TMPDIR || '/tmp', 'mt-layout-' + process.pid + '.json');
const BAD = path.join(process.env.TMPDIR || '/tmp', 'mt-layout-bad-' + process.pid + '.json');
// a script run in the container, with what comes from the database as its arguments ($1…), never in its text
const sh = (script, ...args) => execFileSync('docker', ['exec', C, 'sh', '-c', script, 'sh', ...args], { encoding: 'utf8' });
const LIB = "title LIKE 'MerTools import %'";
// the pictures the export takes: as the editor's script finds them
const PICS = /(?:^|(?<=[^\w./-]))\/?(images\/[^"'\n<>?#\\]+?\.(?:jpe?g|png|gif|webp|avif))(?=["'\s()<>?#&;,\\]|$)/gi;

// the sections, columns and modules in the order of the page, with their settings (ids left out)
const shape = (page) => page.evaluate(() => {
  const w = app.editor;
  const root = w.document.getElementById('ba-edit-section');
  const strip = (o) => JSON.parse(JSON.stringify(o || {}, (k, v) => (/^item-\d+$/.test(k) || k === 'ind' ? undefined : v)).replace(/item-\d+/g, 'ID'));
  return [...root.querySelectorAll('.ba-section, .ba-row, .ba-grid-column, .ba-item')].map((el) => {
    const col = el.closest('.ba-grid-column-wrapper');
    const kind = el.classList.contains('ba-item') ? [...el.classList].find((c) => /^ba-item-/.test(c)) : el.className.split(' ')[0];
    return kind + (el.classList.contains('ba-grid-column') && col ? ' ' + [...col.classList].filter((c) => /^ba-col-/.test(c)).join(' ') : '') + ' ' + JSON.stringify(strip(w.app.items[el.id]));
  });
});
const ids = (page) => page.evaluate(() => [...app.editor.document.querySelectorAll('#ba-edit-section .ba-item')].map((e) => e.id));
const said = (page) => page.evaluate(() => [...document.querySelectorAll('#ba-notification p, .ba-notification-message p')].map((n) => n.textContent.trim()).join(' '));
const ready = (page) => page.waitForFunction(() => window.app && app.editor && app.editor.app && app.editor.app.items && app.editor.document.getElementById('ba-edit-section'), null, { timeout: 60000 });
const importFile = async (page, file) => {
  await page.waitForSelector('.ba-sidebar .mt-layout-import-side a', { timeout: 15000 });
  const [chooser] = await Promise.all([page.waitForEvent('filechooser', { timeout: 10000 }), page.click('.ba-sidebar .mt-layout-import-side a')]);
  await chooser.setFiles(file);
  await page.waitForTimeout(500);
  await page.waitForFunction(() => !document.querySelector('.mt-md-busy'), null, { timeout: 90000 });
  await page.waitForTimeout(1500);
};

run(async ({ login, editor }) => {
  const admin = await login('light');
  if (process.argv.includes('--install')) await install(admin);
  let made = 0;
  const created = [];
  const lastRow = Number(sql('SELECT COALESCE(MAX(id), 0) FROM #__gridbox_library')[0][0]);
  try {
    // the pictures of the page this copy of the site lacks: made (and removed afterwards)
    const used = [...new Set([...sql(`SELECT CONCAT(params, style) FROM #__gridbox_pages WHERE id = ${SRC}`)[0][0].replace(/\\\//g, '/').matchAll(PICS)].map((m) => m[1]))];
    used.forEach((p) => {
      if (sh('test -f "/var/www/html/$1" && echo y || echo n', p).trim() === 'y') return;
      const f = { jpg: 'imagejpeg', jpeg: 'imagejpeg', png: 'imagepng', gif: 'imagegif', webp: 'imagewebp', avif: 'imageavif' }[p.split('.').pop().toLowerCase()];
      sh('mkdir -p "$(dirname "/var/www/html/$1")" && php -r \'$i = imagecreatetruecolor(40, 30); imagefill($i, 0, 0, 0x3366cc); $argv[2]($i, $argv[1]);\' "/var/www/html/$1" "$2" && chown www-data "/var/www/html/$1"', p, f);
      created.push(p);
    });
    const page = await editor(admin, SRC);
    let refuse = false;
    let asked = '';
    page.on('dialog', (d) => { asked = d.message(); return refuse ? d.dismiss() : d.accept(); });
    await ready(page);
    await page.waitForTimeout(2000);
    const source = await shape(page);
    const sourceIds = await ids(page);

    // the export
    await page.waitForSelector('.ba-sidebar .mt-layout-export-side a', { timeout: 15000 });
    const [download] = await Promise.all([page.waitForEvent('download', { timeout: 60000 }), page.click('.ba-sidebar .mt-layout-export-side a')]);
    await download.saveAs(OUT);
    const doc = JSON.parse(fs.readFileSync(OUT, 'utf8'));
    const pics = Object.keys(doc.images || {});
    check('the file: .gridbox-layout.json, its sections and items', /\.gridbox-layout\.json$/.test(download.suggestedFilename()) && doc.mertools === 'gridbox-layout'
      && Object.keys(doc.items).length === source.length, download.suggestedFilename() + ' ' + Object.keys(doc.items).length + '/' + source.length);
    check('the file: every picture of the page with it', JSON.stringify([...pics].sort()) === JSON.stringify([...used].sort()), pics.join(', ') + ' | ' + used.join(', '));
    check('a notice names the file', (await said(page)).includes(download.suggestedFilename()), await said(page));

    // as on another site: the pictures under paths this one has no file at
    let text = fs.readFileSync(OUT, 'utf8');
    const moved = {};
    pics.forEach((p, i) => { moved[p] = DIR + '/' + i + '-' + path.basename(p); text = text.split(p).join(moved[p]); });
    fs.writeFileSync(OUT, text);
    // and a picture there already, another file: the import's one written next to it
    if (pics.length) sh('mkdir -p "/var/www/html/$1" && printf x > "/var/www/html/$2" && chown -R www-data:www-data "/var/www/html/$1"', DIR, moved[pics[0]]);

    // a new post of the blog
    const title = 'MT układ ' + STAMP;
    await page.evaluate(async ([a, t, title]) => {
      const body = new FormData();
      body.append('app_id', a); body.append('category', ''); body.append('page_theme', t); body.append('title', title); body.append('published', '0');
      body.append(Joomla.getOptions('csrf.token'), '1');
      await fetch('index.php?option=com_gridbox&task=gridbox.createPage', { method: 'POST', body });
    }, [BLOG[0], BLOG[1], title]);
    made = Number((sql(`SELECT id FROM #__gridbox_pages WHERE title = '${title}'`)[0] || [0])[0]);
    check('the new post made', made > 0, title);
    await editor(page, made);
    await ready(page);
    await page.waitForTimeout(2000);

    fs.writeFileSync(BAD, JSON.stringify({ hello: 1 }));
    await importFile(page, BAD);
    check('a file of another kind refused', /MerTools/.test(await said(page)) && !(await shape(page)).some((s) => /ba-item-image/.test(s)), await said(page));

    // a file with what would run at once in the editor: asked first, refused, nothing put in and nothing run
    const doc0 = JSON.parse(fs.readFileSync(OUT, 'utf8'));
    fs.writeFileSync(BAD, JSON.stringify({ ...doc0, html: doc0.html.replace('<div', '<img src="x" onerror="window.mtRan=1"><div') }));
    refuse = true;
    const empty = await shape(page);
    await importFile(page, BAD);
    refuse = false;
    check('a file with active content: asked, refused, nothing put in or run', /onerror|skrypt|script/i.test(asked) || asked.length > 20
      ? JSON.stringify(await shape(page)) === JSON.stringify(empty) && !(await page.evaluate(() => app.editor.mtRan || window.mtRan)) : false, asked.slice(0, 120));

    await page.evaluate(() => document.querySelectorAll('#ba-notification p, .ba-notification-message p').forEach((n) => { n.textContent = ''; }));
    await importFile(page, OUT);
    // (the pictures at their new paths: as in the file before they were moved)
    const back = Object.entries(moved).flatMap(([p, m]) => [[m.replace(/(\.[^.]+)$/, '-1$1'), p], [m, p]]);
    const all = await shape(page);
    check('the new post\'s own empty section replaced', all.length === source.length, all.length + '/' + source.length);
    const got = all.map((s) => back.reduce((t, [m, p]) => t.split(m).join(p), s));
    const gotIds = await ids(page);
    const diff = (a, b, at = '') => (a && b && typeof a === 'object' && typeof b === 'object'
      ? [...new Set([...Object.keys(a), ...Object.keys(b)])].flatMap((k) => diff(a[k], b[k], at + '.' + k))
      : JSON.stringify(a) === JSON.stringify(b) ? [] : [at + ' ' + JSON.stringify(a) + ' vs ' + JSON.stringify(b)]);
    const at = got.findIndex((s, i) => s !== source[i]);
    check('the same sections, columns and modules with their settings', JSON.stringify(got) === JSON.stringify(source),
      at < 0 ? '' : at + ' ' + source[at].split(' ')[0] + ' ' + diff(JSON.parse(got[at].replace(/^[^{]*/, '')), JSON.parse(source[at].replace(/^[^{]*/, ''))).slice(0, 8).join('; '));
    check('new ids, not those of the file', gotIds.length && !gotIds.some((id) => sourceIds.includes(id)), gotIds.slice(0, 3).join(','));
    const first = pics.length ? moved[pics[0]].replace(/(\.[^.]+)$/, '-1$1') : '';
    if (pics.length) {
      const there = sh('cd /var/www/html && ls "$1"', DIR).trim().split('\n');
      check('the pictures written; the one whose name was taken next to it (-1)', there.length === pics.length + 1 && there.includes(path.basename(first)), there.join(', '));
      // (in the page or in the settings of its modules: a background is only there)
      const html = await page.evaluate(() => app.editor.document.getElementById('ba-edit-section').innerHTML + JSON.stringify(app.editor.app.items));
      const lost = [first, ...pics.slice(1).map((p) => moved[p])].filter((p) => !html.includes(p));
      check('the page points at the written pictures', !lost.length, lost.join(', '));
    }
    check('Gridbox\'s library without the row of the import', Number(sql(`SELECT COUNT(*) FROM #__gridbox_library WHERE id > ${lastRow} AND ${LIB}`)[0][0]) === 0);
    // (Gridbox 3 shows a notice after the one on the screen, a few seconds later)
    await page.waitForFunction(() => /\d/.test([...document.querySelectorAll('#ba-notification p, .ba-notification-message p')].map((n) => n.textContent).join(' ')), null, { timeout: 10000 }).catch(() => {});
    check('a notice of the sections added', /\d/.test(await said(page)), await said(page));

    // into a page with content: its sections kept, the import one step of the history
    const once = await shape(page);
    const steps = await page.evaluate(() => app.hIndex);
    await importFile(page, OUT);
    check('the import one step of the history, the steps before it kept', await page.evaluate(() => app.hIndex) === steps + 1, String(steps));
    const twice = await shape(page);
    check('into a page with content: its own sections kept, the layout after them', twice.length === 2 * once.length
      && JSON.stringify(twice.slice(0, once.length)) === JSON.stringify(once), twice.length + '/' + 2 * once.length);
    await page.evaluate(() => app.checkModule('actionUndo'));
    await page.waitForTimeout(1500);
    check('one undo takes the whole import back', JSON.stringify(await shape(page)) === JSON.stringify(once), (await shape(page)).length + '/' + once.length);

    // saved: the post's page
    await page.click('.gridbox-save > span, .gridbox-save');
    await page.waitForFunction(() => document.querySelector('.gridbox-save').dataset.action !== 'clicked', null, { timeout: 30000 });
    await page.waitForTimeout(2000);
    const saved = sql(`SELECT params FROM #__gridbox_pages WHERE id = ${made}`)[0][0];
    check('saved with the pictures and the columns', saved.includes(first) && (saved.match(/ba-grid-column-wrapper/g) || []).length === source.filter((s) => /^ba-grid-column/.test(s)).length);
    sql(`UPDATE #__gridbox_pages SET published = 1 WHERE id = ${made}`);
    const front = await page.context().newPage();
    // (a copy of a site whose blog's posts are not shown, Gridbox's error with every post: the page left unchecked)
    const other = sql(`SELECT id FROM #__gridbox_pages WHERE app_id = ${BLOG[0]} AND published = 1 AND id <> ${made} AND page_category <> 'trashed' LIMIT 1`)[0];
    if (other && (await front.goto(URL_ + '/index.php?option=com_gridbox&view=page&id=' + other[0])).status() !== 200) {
      console.log('SKIP the post\'s page: the posts of this blog give an error here as well (post ' + other[0] + ')');
    } else {
      const r = await front.goto(URL_ + '/index.php?option=com_gridbox&view=page&id=' + made, { waitUntil: 'load' });
      check('the post\'s page shows the picture', r.status() === 200 && (!first || await front.evaluate((p) => [...document.images].some((i) => i.currentSrc.includes(p.split('/').pop()) && i.naturalWidth > 0), first)), r.status() + ' ' + (await front.evaluate(() => document.body.innerText.slice(0, 300))));
    }
    await front.close();

    // an Overlay Section: its window (Gridbox 3 keeps it on the page's body while editing) goes with the export
    // (Gridbox 2's editor answers the adding of a module from a script with nothing: as in md-import.test.js there)
    if (!/^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0])) {
      console.log('SKIP the Overlay Section: Gridbox 2 adds no module from a script');
      return;
    }
    const overlay = await page.evaluate(async () => {
      const w = app.editor;
      const column = w.document.querySelector('#ba-edit-section .ba-grid-column');
      const known = new Set([...column.querySelectorAll(':scope > .ba-item')].map((e) => e.id));
      w.app.edit = column.id;
      if (window.EditItem) window.EditItem.addTarget = column;
      if (w.app.pluginLoader) await w.app.pluginLoader.load(w.$g(column), 'overlay-section', 0);
      else w.app.checkModule('loadPlugin', { data: 'overlay-section', selector: 0 });
      for (let i = 0; i < 100; i++) {
        const el = [...column.querySelectorAll(':scope > .ba-item-overlay-section')].find((e) => !known.has(e.id));
        if (el) {
          const sel = '[data-id="' + el.dataset.overlay + '"]';
          const box = w.document.querySelector('.ba-modal-backdrop' + sel + ', .ba-overlay-section-backdrop' + sel);
          return box && box.querySelector('.ba-section') ? el.dataset.overlay : '';
        }
        await new Promise((r) => setTimeout(r, 100));
      }
      return 'none: ' + [...column.querySelectorAll(':scope > .ba-item')].filter((e) => !known.has(e.id)).map((e) => e.className + ' ' + (e.dataset.overlay || '')).join(' | ')
        + ' || ' + [...w.document.querySelectorAll('[class*="overlay"]')].map((e) => e.className).slice(0, 8).join(' | ');
    });
    check('an Overlay Section added to the post (its window with a section)', !!overlay && !/^none/.test(overlay), overlay);
    await page.keyboard.press('Escape');
    const [download2] = await Promise.all([page.waitForEvent('download', { timeout: 60000 }), page.click('.ba-sidebar .mt-layout-export-side a')]);
    await download2.saveAs(OUT);
    const doc2 = JSON.parse(fs.readFileSync(OUT, 'utf8'));
    const tpl = await page.evaluate((html) => {
      const d = document.createElement('div');
      d.innerHTML = html;
      const box = d.querySelector('.ba-item-overlay-section .ba-modal-backdrop, .ba-item-overlay-section .ba-overlay-section-backdrop');
      return box ? box.querySelectorAll('.ba-section').length : 0;
    }, doc2.html);
    check('the export: the Overlay Section with its window inside', tpl > 0, String(tpl));
    const windows = () => page.evaluate(() => app.editor.document.querySelectorAll('.ba-modal-backdrop .ba-section, .ba-overlay-section-backdrop .ba-section').length);
    const beforeOverlay = await windows();
    await importFile(page, OUT);
    check('imported: a second window with its section', (await windows()) > beforeOverlay, (await windows()) + ' > ' + beforeOverlay);
  } finally {
    created.forEach((p) => sh('rm -f "/var/www/html/$1" && cd /var/www/html && rmdir -p --ignore-fail-on-non-empty "$(dirname "$1")" 2>/dev/null; true', p));
    if (made) sql(`DELETE FROM #__gridbox_pages WHERE id = ${made}`);
    // only the rows of this run's imports (a row left by a failed one)
    sql(`DELETE FROM #__gridbox_library WHERE id > ${lastRow} AND ${LIB}`);
    sh('rm -rf "/var/www/html/$1"', DIR);
    fs.rmSync(OUT, { force: true });
    fs.rmSync(BAD, { force: true });
  }
});
