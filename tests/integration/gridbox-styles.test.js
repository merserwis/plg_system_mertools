/**
 * Gridbox's stylesheets of before an update made again (Feature/GridboxStyles): the site as Gridbox 3 finds it
 * after its installation over Gridbox 2, the stylesheets Gridbox 2 made still there (a page's, responsive.css
 * older than Gridbox's manifest).
 *  - Gridbox 3: the first view removes them as Gridbox's save in the editor does: the page's stylesheet made
 *    again by Gridbox 3 (not Gridbox 2's), a new time of the page and of the theme in the addresses of their
 *    stylesheets already in that view's HTML (Gridbox would name the page's old time there), responsive.css made again; noted in MerTools' log; the next view removes nothing more;
 *    a blog (app-<id>.css) and a system page (system-page-<id>.css, also one without a time) made at their first
 *    view: that view's HTML with the new time; while another request holds MerTools' lock nothing is removed,
 *    afterwards it is; a removal failing after Gridbox's purge (the theme's row refused by a CHECK of the test)
 *    leaves responsive.css made again by Gridbox (not an empty file), a warning in the log, no retry;
 *  - Gridbox 2: nothing removed.
 * Run: MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/gridbox-styles.test.js
 *      MT_CONTAINER=gbxtest-joomla MT_URL=http://127.0.0.1:18087 node tests/integration/gridbox-styles.test.js
 */
const { execFileSync, spawn } = require('child_process');
const { run, check, sql, install, C, URL_ } = require('./lib');

const q = (s) => "'" + String(s).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";
const root = (cmd) => execFileSync('docker', ['exec', C, 'sh', '-c', cmd], { encoding: 'utf8' }).trim();
const THREE = /^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]);
const SITE = '/var/www/html';
const MARK = SITE + '/templates/gridbox/css/storage/responsive.css';
const MANIFEST = SITE + '/administrator/components/com_gridbox/gridbox.xml';
const OLD = '/* made by Gridbox 2 (MerTools test) */ .mt-old { color: red; }';

run(async ({ login }) => {
  const admin = await login('light');
  await install(admin);
  // a page of the test's own (a text in it), viewed once so that Gridbox has made its stylesheet
  sql(`INSERT INTO #__gridbox_pages (title, theme, params, style, fonts, page_alias, page_category, app_id, page_access, published, intro_text, language, created,
    meta_description, meta_keywords, share_description, schema_markup, robots) SELECT 'MT styles test', theme, '', '{}', '[]', 'mt-styles-test', '', 0, 1, 1, '', '*', NOW(),
    '', '', '', '', '' FROM #__gridbox_pages WHERE app_id = 0 ORDER BY id LIMIT 1`);
  const id = Number(sql("SELECT MAX(id) FROM #__gridbox_pages WHERE title = 'MT styles test'")[0][0]);
  const css = `${SITE}/components/com_gridbox/assets/css/storage/style-${id}.css`;
  const [sid, theme] = sql("SELECT id, params FROM #__template_styles WHERE template = 'gridbox' AND client_id = 0 AND home = 1")[0];
  const markTime = root(`stat -c %Y ${MARK} 2>/dev/null || echo none`);
  const view = () => execFileSync('curl', ['-sL', URL_ + '/index.php?option=com_gridbox&view=page&id=' + id], { encoding: 'utf8', maxBuffer: 1 << 26 });
  const themeTime = () => JSON.parse(sql(`SELECT params FROM #__template_styles WHERE id = ${sid}`)[0][0]).time;
  const pageTime = () => sql(`SELECT saved_time FROM #__gridbox_pages WHERE id = ${id}`)[0][0];
  const log = () => root(`grep -c "stylesheets made by the Gridbox before it removed" ${SITE}/administrator/logs/plg_system_mertools.php 2>/dev/null || true`);
  const saved = [];
  let constrained = false;
  try {
    view();
    // after the update: the stylesheets as Gridbox 2 left them, older than Gridbox's installation
    const installed = Number(root(`stat -c %Y ${MANIFEST}`));
    execFileSync('docker', ['exec', '-i', C, 'sh', '-c', `cat > ${css}`], { input: OLD });
    root(`chown www-data:www-data ${css} && touch -d @${installed - 3600} ${css} ${MARK}`);
    // a time of the page's own, older: its address of before the update (Gridbox 2 has none)
    if (THREE) sql(`UPDATE #__gridbox_pages SET saved_time = '2026-01-01-00-00-00' WHERE id = ${id}`);
    const before = { theme: themeTime(), page: THREE ? pageTime() : '', log: Number(log() || 0) };
    const html = view();
    if (THREE) {
      const made = root(`cat ${css} 2>/dev/null || echo missing`);
      const mark = Number(root(`stat -c %Y ${MARK} 2>/dev/null || echo 0`));
      check('Gridbox 3, the first view after the update: the page\'s stylesheet made again by Gridbox 3', made !== 'missing' && !made.includes('made by Gridbox 2'), made.slice(0, 120));
      check('…a new time of the page and of the theme, in the addresses of their stylesheets', pageTime() !== before.page && themeTime() !== before.theme
        && html.includes(`style-${id}.css?${pageTime()}`) && html.includes('responsive.css?' + themeTime()), JSON.stringify({ before, page: pageTime(), theme: themeTime() }));
      check('…responsive.css made again (newer than Gridbox\'s installation)', mark >= installed, mark + ' < ' + installed);
      check('…noted in MerTools\' log', Number(log() || 0) === before.log + 1, log());
      const after = themeTime();
      view();
      check('…the next view: nothing removed again', themeTime() === after && root(`cat ${css}`) === made);

      // a blog and a system page, their stylesheets made at their first view after the removal
      const get = (q) => execFileSync('curl', ['-sL', URL_ + '/index.php?option=com_gridbox&' + q], { encoding: 'utf8', maxBuffer: 1 << 26 });
      const app = sql("SELECT id, saved_time FROM #__gridbox_app WHERE type = 'blog' AND published = 1 ORDER BY id LIMIT 1")[0];
      const sys = sql("SELECT id, saved_time FROM #__gridbox_system_pages WHERE type = 'search' ORDER BY id LIMIT 1")[0];
      if (app) saved.push(['#__gridbox_app', ...app]);
      if (sys) saved.push(['#__gridbox_system_pages', ...sys]);
      const time = (table, row) => sql(`SELECT saved_time FROM ${table} WHERE id = ${row}`)[0][0];
      if (app) {
        sql(`UPDATE #__gridbox_app SET saved_time = '2026-01-01-00-00-00' WHERE id = ${app[0]}`);
        root(`rm -f ${SITE}/components/com_gridbox/assets/css/storage/app-${app[0]}.css`);
        const blog = get(`view=blog&app=${app[0]}&id=0`);
        check('…a blog: its first view names its new time', time('#__gridbox_app', app[0]) !== '2026-01-01-00-00-00' && blog.includes(`app-${app[0]}.css?${time('#__gridbox_app', app[0])}`),
          (blog.match(/app-\d+\.css[^"]*/) || [''])[0]);
      }
      if (sys) {
        for (const before of ['2026-01-01-00-00-00', '']) {
          sql(`UPDATE #__gridbox_system_pages SET saved_time = '${before}' WHERE id = ${sys[0]}`);
          root(`rm -f ${SITE}/templates/gridbox/css/storage/system-page-${sys[0]}.css`);
          const page = get(`view=system&id=${sys[0]}`);
          check(`…a system page (time before: "${before}"): its first view names its new time`, time('#__gridbox_system_pages', sys[0]) > '2026-01-01-00-00-00'
            && page.includes(`system-page-${sys[0]}.css?${time('#__gridbox_system_pages', sys[0])}`), (page.match(/system-page-\d+\.css[^"]*/) || [''])[0]);
        }
      }

      // MerTools' lock held by another request: nothing removed; then removed
      const stale = () => {
        execFileSync('docker', ['exec', '-i', C, 'sh', '-c', `cat > ${css}`], { input: OLD });
        root(`chown www-data:www-data ${css} && touch -d @${installed - 3600} ${css} ${MARK}`);
      };
      stale();
      const holder = spawn('docker', ['exec', '-i', C, 'php', '-r', 'require "/var/www/html/configuration.php"; $c = new JConfig();'
        + ' $p = new PDO("mysql:host=" . $c->host . ";dbname=" . $c->db, $c->user, $c->password);'
        + ' $p->query("SELECT GET_LOCK(" . $p->quote(substr("mertools_styles_" . md5("/var/www/html|" . $c->dbprefix), 0, 64)) . ", 0)"); echo "held\\n"; sleep(6);']);
      await new Promise((ok) => holder.stdout.once('data', ok));
      const logBefore = Number(log() || 0);
      view();
      check('…the lock held by another request: nothing removed', root(`cat ${css}`) === OLD && Number(log() || 0) === logBefore);
      await new Promise((ok) => holder.once('exit', ok));
      view();
      check('…the lock free: removed', root(`cat ${css}`) !== OLD && Number(log() || 0) === logBefore + 1);

      // the removal failing after Gridbox's purge: responsive.css must be Gridbox's again, not an empty file
      stale();
      const marked = JSON.parse(theme);
      marked.time = '';
      marked.mt_refuse = 1;
      sql(`UPDATE #__template_styles SET params = ${q(JSON.stringify(marked))} WHERE id = ${sid}`);
      sql(`ALTER TABLE #__template_styles ADD CONSTRAINT mt_styles_test CHECK (params NOT LIKE '%"mt_refuse"%' OR params LIKE '%"time":""%')`);
      constrained = true;
      const warn = () => Number(root(`grep -c "stylesheets of before its update not all removed" ${SITE}/administrator/logs/plg_system_mertools.php 2>/dev/null || true`) || 0);
      const warned = warn();
      view();
      const size = Number(root(`stat -c %s ${MARK} 2>/dev/null || echo 0`));
      check('…a removal failing after the purge: responsive.css made again by Gridbox, not empty', size > 0 && warn() === warned + 1, size + ' bytes, warnings ' + warned + ' -> ' + warn());
      view();
      check('…and not tried again', warn() === warned + 1 && Number(root(`stat -c %s ${MARK}`)) > 0);
    } else {
      check('Gridbox 2: nothing removed', root(`cat ${css}`) === OLD && themeTime() === before.theme, root(`cat ${css}`).slice(0, 80));
    }
  } finally {
    if (constrained) sql('ALTER TABLE #__template_styles DROP CONSTRAINT mt_styles_test');
    for (const [table, row, time] of saved) sql(`UPDATE ${table} SET saved_time = ${q(time)} WHERE id = ${row}`);
    sql(`UPDATE #__template_styles SET params = ${q(theme)} WHERE id = ${sid}`);
    sql(`DELETE FROM #__gridbox_pages WHERE id = ${id}`);
    root(`rm -f ${css}`);
    if (!THREE && markTime !== 'none') root(`touch -d @${markTime} ${MARK}`);
  }
});
