/**
 * Google's fonts of Gridbox 2 outside Gridbox's library of fonts (Feature/FontLibrary): the theme's H1 in a
 * Google font the library lacks and a page with another, as Gridbox 2 left them.
 *  - Gridbox 3: an Author whom only the page's own permissions let edit it opens its editor: each font and style
 *    put in the library once, a font Google does not have (an uploaded one gone from the library) left out;
 *    the theme's typography, opened by its button with H1 chosen, shows the H1's font in "Family"; opened
 *    again: no second row;
 *  - Gridbox 2: its library left as it is (its editor shows a font by name).
 * Run: MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/font-library.test.js
 *      MT_CONTAINER=gbxtest-joomla MT_URL=http://127.0.0.1:18087 node tests/integration/font-library.test.js
 */
const crypto = require('crypto');
const { run, check, cli, sql, install, URL_ } = require('./lib');

const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const THREE = /^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]);
const OURS = "font IN ('Noto+Serif+Display', 'Josefin+Sans', 'Mt+Uploaded+Font')";
const AUTHOR = 'mtfa' + crypto.randomBytes(3).toString('hex');
const AUTHOR_PASS = crypto.randomBytes(12).toString('hex');

run(async ({ login, editor }) => {
  if (Number(sql(`SELECT COUNT(*) FROM #__gridbox_fonts WHERE ${OURS}`)[0][0])) throw new Error('the library already has a font of the test');
  const [sid, theme] = sql("SELECT id, params FROM #__template_styles WHERE template = 'gridbox' AND client_id = 0 AND home = 1")[0];
  // Gridbox 3: a page of the test's own, with Josefin Sans in its fonts (pages copied from Gridbox 2 can break
  // Gridbox 3's editor by themselves: AddToCart::apply() given null); Gridbox 2: a page of the site, as it is
  let made = 0;
  if (THREE) {
    sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
      meta_description, meta_keywords, share_description, schema_markup, robots) SELECT 'MT fonts test', theme, '', '{}', '{"Josefin+Sans":["300"]}', 'mt-fonts-test', '', 0, 1, 1, '', '*', NOW(),
      '', '', '', '', '' FROM #__gridbox_pages WHERE app_id = 0 ORDER BY id LIMIT 1`);
    made = Number(sql("SELECT MAX(id) FROM #__gridbox_pages WHERE title = 'MT fonts test'")[0][0]);
  }
  const id = made || Number(sql("SELECT id FROM #__gridbox_pages WHERE page_category <> 'trashed' ORDER BY app_id = 0 DESC, id LIMIT 1")[0][0]);
  const pageFonts = sql(`SELECT fonts FROM #__gridbox_pages WHERE id = ${id}`)[0][0];
  const rows = () => sql(`SELECT font, styles FROM #__gridbox_fonts WHERE ${OURS} ORDER BY font, styles`).map((r) => r.join(' ')).join(', ');
  const admin = await login('light');
  let restoreAsset = null;
  try {
    await install(admin);
    const j = JSON.parse(theme);
    j.params.desktop.h1['font-family'] = 'Noto+Serif+Display';
    j.params.desktop.h1['font-weight'] = '400';
    const f = JSON.parse(j.fonts || '{}');
    f['Noto+Serif+Display'] = ['400', '700i'];
    f['Mt+Uploaded+Font'] = ['400'];
    j.fonts = JSON.stringify(f);
    sql(`UPDATE #__template_styles SET params = ${q(JSON.stringify(j))} WHERE id = ${sid}`);
    sql(`UPDATE #__gridbox_pages SET fonts = ${q(JSON.stringify({ ...JSON.parse(pageFonts && pageFonts.startsWith('{') ? pageFonts : '{}'), 'Josefin+Sans': ['300'] }))} WHERE id = ${id}`);
    if (!THREE) {
      await (await editor(await login('light'), id)).context().close();
      check('Gridbox 2: the library as it was (its editor shows a font by name)', rows() === '', rows());
      return;
    }

    // an Author (no Edit of Gridbox's) whom the page's own permissions let edit it
    cli('user:add', '--username=' + AUTHOR, '--name=MerTools fonts test', '--password=' + AUTHOR_PASS, '--email=' + AUTHOR + '@example.invalid', '--usergroup=Author');
    const allow = '{"core.edit":{"3":1}}';
    const [asset] = sql(`SELECT id, rules FROM #__assets WHERE name = 'com_gridbox.page.${id}'`);
    if (asset) {
      sql(`UPDATE #__assets SET rules = ${q(allow)} WHERE id = ${asset[0]}`);
      restoreAsset = () => sql(`UPDATE #__assets SET rules = ${q(asset[1])} WHERE id = ${asset[0]}`);
    } else {
      const rootRgt = Number(sql('SELECT rgt FROM #__assets WHERE id = 1')[0][0]);
      sql('UPDATE #__assets SET rgt = rgt + 2 WHERE id = 1');
      sql(`INSERT INTO #__assets (parent_id, lft, rgt, level, name, title, rules) VALUES (1, ${rootRgt}, ${rootRgt + 1}, 1, 'com_gridbox.page.${id}', 'MerTools fonts test', ${q(allow)})`);
      restoreAsset = () => {
        sql(`DELETE FROM #__assets WHERE name = 'com_gridbox.page.${id}' AND lft = ${rootRgt}`);
        sql(`UPDATE #__assets SET rgt = ${rootRgt} WHERE id = 1 AND rgt = ${rootRgt + 2}`);
      };
    }
    const asAuthor = await (await admin.context().browser().newContext({ viewport: { width: 1440, height: 900 } })).newPage();
    const url = URL_ + '/index.php?option=com_gridbox&view=editor&tmpl=component&id=' + id;
    await asAuthor.goto(url, { waitUntil: 'load', timeout: 90000 });
    const form = (await asAuthor.$('.ba-username:visible')) ? ['.ba-username', '.ba-password'] : ['#login-modal input[name="username"]', '#login-modal input[name="password"]'];
    await asAuthor.fill(form[0], AUTHOR);
    await asAuthor.fill(form[1], AUTHOR_PASS);
    await Promise.all([asAuthor.waitForNavigation({ timeout: 90000 }).catch(() => {}),
      form[0] === '.ba-username' ? asAuthor.keyboard.press('Enter') : asAuthor.click('#login-modal .login-button')]);
    if (!(await asAuthor.$('.gridbox-save'))) await asAuthor.goto(url, { waitUntil: 'load', timeout: 90000 });
    const opened = !!(await asAuthor.waitForSelector('.gridbox-save', { timeout: 60000 }).catch(() => null));
    await asAuthor.context().close();
    // the Author's edit lock of the page (MerTools' one person at a time) would keep the next editor out
    try { sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${id}'`); } catch (e) { /* no lock table */ }

    check('Gridbox 3: the editor opened by an Author with the page\'s own Edit: the theme\'s and the page\'s Google fonts put in the library, '
      + 'a font Google does not have left out', opened && rows() === 'Josefin+Sans 300, Noto+Serif+Display 400, Noto+Serif+Display 700i'
      && Number(sql("SELECT COUNT(*) FROM #__gridbox_fonts WHERE font = 'Noto+Serif+Display' AND (custom_src = '' OR custom_src IS NULL)")[0][0]) === 2, opened + ' ' + rows());
    // the theme's typography as one opens it: Theme, Type H1, its Family
    // Gridbox 3 takes one login from an address in 4 s (FormSpeedLimiter): the Author's was just now
    await admin.waitForTimeout(5000);
    const ed = await editor(await login('light'), id);
    await ed.waitForFunction(() => window.app && app.editor && app.editor.app, null, { timeout: 60000 });
    await ed.waitForTimeout(1000);
    await ed.click('.ba-theme-editor');
    await ed.waitForSelector('#theme-settings-dialog .typography-select', { state: 'visible' });
    await ed.selectOption('#theme-settings-dialog .typography-select', 'h1');
    await ed.waitForTimeout(500);
    const family = await ed.evaluate(() => {
      const s = document.querySelector('#theme-settings-dialog select[data-option="font-family"]');
      return s ? { value: s.value, shown: s.selectedIndex >= 0 ? s.options[s.selectedIndex].textContent.trim() : '',
        weights: [...document.querySelectorAll('#theme-settings-dialog select[data-option="font-weight"] option')].map((o) => o.value).filter((v) => v !== '@default') } : null;
    });
    await ed.context().close();
    check('…the theme\'s typography, H1: "Family" shows Noto Serif Display, its weights listed', !!family && family.value === 'Noto+Serif+Display'
      && family.shown === 'Noto Serif Display' && family.weights.sort().join() === '400,700i', JSON.stringify(family));
    await admin.waitForTimeout(5000);
    await (await editor(await login('light'), id)).context().close();
    check('…opened again: no second row', rows() === 'Josefin+Sans 300, Noto+Serif+Display 400, Noto+Serif+Display 700i', rows());
  } finally {
    if (restoreAsset) restoreAsset();
    sql(`UPDATE #__template_styles SET params = ${q(theme)} WHERE id = ${sid}`);
    if (made) {
      sql(`DELETE FROM #__gridbox_pages WHERE id = ${made}`);
      try { sql(`DELETE FROM #__mertools_locks WHERE lock_key = 'page:${made}'`); } catch (e) { /* no lock table */ }
    } else {
      sql(`UPDATE #__gridbox_pages SET fonts = ${pageFonts === null ? 'NULL' : q(pageFonts)} WHERE id = ${id}`);
    }
    sql(`DELETE FROM #__gridbox_fonts WHERE ${OURS}`);
    if (Number(sql(`SELECT COUNT(*) FROM #__users WHERE username = '${AUTHOR}'`)[0][0])) {
      try { sql(`DELETE FROM #__mertools_locks WHERE user_id = (SELECT id FROM #__users WHERE username = '${AUTHOR}')`); } catch (e) { /* no lock table */ }
      cli('user:delete', '--username=' + AUTHOR);
    }
  }
});
