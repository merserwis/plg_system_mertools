/**
 * An app deleted with Gridbox's own Delete (Gridbox 3: content.delete; Gridbox 2: pages.deleteApp) and brought
 * back from the copy MerTools made before the deletion: every row of the app, its pages and what hangs on them
 * (AppGuard::PLAN) as before. The app's lock refuses the deletion first. A copy made by hand first is the way back
 * if the test fails half-way.
 * Run: MT_CONTAINER=gbx-web MT_URL=http://127.0.0.1:18091 node tests/integration/apps-restore.test.js
 */
const { run, check, sql, URL_ } = require('./lib');

const THREE = /^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]);
const W = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
// the smallest app with pages (blog or shop), the more page fields the better
const APP = Number(sql(`SELECT a.id FROM #__gridbox_app a JOIN #__gridbox_pages p ON p.app_id = a.id WHERE a.type IN ('blog', 'products')
  GROUP BY a.id ORDER BY COUNT(*) > 60, (SELECT COUNT(*) FROM #__gridbox_page_fields f JOIN #__gridbox_pages q ON q.id = f.page_id WHERE q.app_id = a.id) = 0,
  COUNT(*) LIMIT 1`)[0][0]);

// the rows of the app, table by table, as AppGuard::PLAN reaches them
const PAGES = `(SELECT id FROM #__gridbox_pages WHERE app_id = ${APP})`;
const FIELDS = `(SELECT id FROM #__gridbox_fields WHERE app_id = ${APP})`;
const COMMENTS = `(SELECT id FROM #__gridbox_comments WHERE page_id IN ${PAGES})`;
const REVIEWS = `(SELECT id FROM #__gridbox_reviews WHERE page_id IN ${PAGES})`;
const PLAN = {
  '#__gridbox_app': `id = ${APP}`, '#__gridbox_apps_order_map': `item_id = ${APP}`, '#__gridbox_categories': `app_id = ${APP}`,
  '#__gridbox_fields': `app_id = ${APP}`, '#__gridbox_fields_data': `field_id IN ${FIELDS}`, '#__gridbox_pages': `app_id = ${APP}`,
  '#__gridbox_page_fields': `page_id IN ${PAGES}`, '#__gridbox_fields_desktop_files': `page_id IN ${PAGES}`,
  '#__gridbox_category_page_map': `page_id IN ${PAGES}`, '#__gridbox_store_product_data': `product_id IN ${PAGES}`,
  '#__gridbox_store_product_variations_map': `product_id IN ${PAGES}`, '#__gridbox_tags_map': `page_id IN ${PAGES}`,
  '#__gridbox_comments': `page_id IN ${PAGES}`, '#__gridbox_comments_attachments': `comment_id IN ${COMMENTS}`,
  '#__gridbox_comments_likes_map': `comment_id IN ${COMMENTS}`, '#__gridbox_reviews': `page_id IN ${PAGES}`,
  '#__gridbox_reviews_attachments': `comment_id IN ${REVIEWS}`, '#__gridbox_reviews_likes_map': `comment_id IN ${REVIEWS}`,
  '#__gridbox_store_badges_map': `product_id IN ${PAGES}`, '#__gridbox_store_related_products': `product_id IN ${PAGES}`,
  '#__gridbox_authors_map': `page_id IN ${PAGES}`,
};
// (sql() puts the prefix in place of #__, also in a string)
const prefix = sql("SELECT '#__'")[0][0];
const tables = new Set(sql('SHOW TABLES').map((r) => r[0]));
const snapshot = () => {
  const out = {};
  for (const [table, where] of Object.entries(PLAN)) {
    if (!tables.has(table.replace('#__', prefix))) continue;
    out[table] = sql(`SELECT * FROM ${table} WHERE ${where} ORDER BY 1`).map((r) => JSON.stringify(r)).sort();
  }
  return out;
};
const params = sql(`SELECT params FROM #__extensions WHERE ${W}`)[0][0];
const setParams = (change) => sql(`UPDATE #__extensions SET params = ${change} WHERE ${W}`);

run(async ({ login }) => {
  check('Gridbox ' + (THREE ? 3 : 2) + ': an app with pages to test on', APP > 0, String(APP));
  const before = snapshot();
  check('its rows read', before['#__gridbox_pages'].length > 0, JSON.stringify(Object.fromEntries(Object.entries(before).map(([t, r]) => [t, r.length]))));
  const page = await login('light');
  await page.goto(URL_ + '/administrator/index.php?option=com_gridbox');
  const token = await page.evaluate(() => Joomla.getOptions('csrf.token'));
  const action = async (name, data = {}) => (await page.request.post(URL_ + '/administrator/index.php?option=com_plugins&mertools_action=' + name,
    { form: { [token]: '1', ...data }, headers: { 'X-Requested-With': 'XMLHttpRequest' } })).json();
  const remove = async () => (await page.request.post(URL_ + '/administrator/index.php?option=com_gridbox&task=' + (THREE ? 'content.delete' : 'pages.deleteApp'),
    { form: THREE ? { [token]: '1', 'cid[]': String(APP) } : { [token]: '1', blog: String(APP) } })).text();
  const exists = () => sql(`SELECT COUNT(*) FROM #__gridbox_app WHERE id = ${APP}`)[0][0] > 0;

  // the way back if anything below fails
  const safe = await action('apps_backup', { app: APP });
  const safety = safe.success && safe.copies.find((c) => Number(c.app_id) === APP && c.reason === 'manual');
  check('a copy by hand first', !!safety, JSON.stringify(safe).slice(0, 300));
  if (!safety) return;
  try {
    setParams(`JSON_SET(params, '$.apps_protect', '1', '$.apps_unlocked', JSON_ARRAY(), '$.apps_backup_delete', '1', '$.apps_backup_required', '1')`);
    const refused = await remove();
    check('locked: Gridbox\'s Delete refused, the app still there', exists(), refused.slice(0, 200));

    setParams(`JSON_SET(params, '$.apps_unlocked', JSON_ARRAY('${APP}'))`);
    await remove();
    check('unlocked: deleted by Gridbox', !exists() && sql(`SELECT COUNT(*) FROM #__gridbox_pages WHERE app_id = ${APP}`)[0][0] === 0);
    const list = await action('apps_list');
    const copy = list.copies.find((c) => Number(c.app_id) === APP && c.reason === 'delete');
    check('a copy made before the deletion', !!copy, JSON.stringify(list.copies.slice(0, 3)));

    const back = await action('apps_restore', { file: copy ? copy.file : safety.file });
    check('restored', back.success && back.result.app === 1, JSON.stringify(back).slice(0, 300));
    const after = snapshot();
    const differ = Object.keys(before).filter((t) => JSON.stringify(before[t]) !== JSON.stringify(after[t]));
    check('every row as before, table by table', differ.length === 0,
      differ.map((t) => `${t}: ${before[t].length} -> ${after[t].length} ${(before[t].find((r) => !after[t].includes(r)) || '').slice(0, 160)}`).join(' | '));
    await action('apps_delete', { file: safety.file });
  } finally {
    setParams(`UNHEX('${Buffer.from(params).toString('hex')}')`);
    if (!exists()) {
      await action('apps_restore', { file: safety.file });
      console.log('the app put back from the copy by hand: ' + safety.file);
    }
  }
});
