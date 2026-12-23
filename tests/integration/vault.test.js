/**
 * Integration test of the encryption of customers' data (2.1.0), on the docker Joomla + Gridbox (and
 * Balbooa Forms where the copy has it): the password and the recovery key made in the panel, orders of
 * the test sealed when due and only then, masks in Gridbox's own list, answer and CSV export, the data
 * shown and exported (an encrypted ZIP) for the password, wrong passwords counted, an order edited by
 * Gridbox (rows deleted and added again, a mask, a new value and nothing saved), the rounds after a page of the site, a form
 * really sent with a file: sealed at once, the file later, downloaded as it was; deleted with their
 * order or submission; the files of an order; a key made or turned off by somebody else meanwhile, an order
 * saved while everything is put back, the folder of Forms changed; everything put back at the end, the copy's own orders unchanged to the letter.
 *
 *   node tests/integration/vault.test.js [--install]
 */
'use strict';
const { execFileSync, spawn } = require('child_process');
const crypto = require('crypto');
const { ADMIN, C, URL_, check, sql, cli, run, install } = require('./lib');

const root = (cmd, input) => execFileSync('docker', ['exec', '-i', '-u', '0', C, 'sh', '-c', cmd], { encoding: 'utf8', input });
const has = (table) => sql(`SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = '${table}'`)[0][0] > 0;
const FORMS = has('#__baforms_submissions');
const PASS = 'test hasła żółw 42 dach';
const INFO = '#__gridbox_store_order_customer_info';
const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const OWN = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
const hash = () => sql(`SELECT COUNT(*), MD5(GROUP_CONCAT(MD5(CONCAT_WS('|', id, order_id, customer_id, title, type, value)) ORDER BY id SEPARATOR '')) FROM ${INFO}`).join();
const values = (order) => Object.fromEntries(sql(`SELECT title, value FROM ${INFO} WHERE order_id = ${order} ORDER BY id`));
const sealed = (order) => Number(sql(`SELECT COUNT(*) FROM #__mertools_vault WHERE source = 'info' AND parent = ${order}`)[0][0]);

const orders = {};
const people = [[9001, 'First name', 'text', 'Żaneta'], [9002, 'Last name', 'text', 'Kowalska-Nowak'], [9003, 'Email', 'email', 'zaneta@example.invalid'], [9004, 'Phone', 'text', '+48 600 100 200'],
  [9005, 'Address', 'text', 'ul. Długa 5 "b" <m. 3>'], [9006, 'Country', 'country', '{"country":"Poland","region":"Łódzkie"}'], [9007, 'Zgoda', 'acceptance', 'tak'], [9008, 'Delivery', 'radio', 'Kurier'], [9003, 'Email 2', 'email', 'druga@example.invalid']];
const fields = (id, list) => list.forEach(([c, t, type, v], i) => sql(`INSERT INTO ${INFO} (order_id, customer_id, cart_id, title, type, value, invoice, options, order_list)
  VALUES (${id}, ${c}, 0, '${t}', '${type}', '${v}', 1, '{}', ${i})`));
const order = (name, status, days) => {
  sql(`INSERT INTO #__gridbox_store_orders (date, status, published, unread, order_number, subtotal, tax, total, currency_symbol, currency_position, params, tax_mode)
    VALUES (DATE_SUB(NOW(), INTERVAL ${days} DAY), '${status}', 1, 0, 'ZZVAULT${name}', '100', '23', '123.45', 'zł', 'right-currency-position', '{}', 'excl')`);
  const id = Number(sql(`SELECT id FROM #__gridbox_store_orders WHERE order_number = 'ZZVAULT${name}'`)[0][0]);
  orders[name] = id;
  fields(id, people);
};
const ATT = 'components/com_gridbox/assets/uploads/attachments';
/** a file the customer added to a product of an order, as Gridbox keeps it: its name in two places */
const orderFile = (id) => {
  sql(`INSERT INTO #__gridbox_store_cart_attachments_map (order_id) VALUES (${id})`);
  sql(`INSERT INTO #__gridbox_store_product_attachments (name, filename, date, attachment_id) SELECT 'Projekt Kowalska.pdf', 'zzvault-1.pdf', NOW(), MAX(id) FROM #__gridbox_store_cart_attachments_map WHERE order_id = ${id}`);
  const file = Number(sql("SELECT id FROM #__gridbox_store_product_attachments WHERE filename = 'zzvault-1.pdf'")[0][0]);
  sql(`INSERT INTO #__gridbox_store_order_products (order_id, title, extra_options) VALUES (${id}, 'ZZVAULT', '${JSON.stringify({ count: 1, price: 0, items: { 7: { title: 'Plik', attachments: [{ id: file, name: 'Projekt Kowalska.pdf', filename: 'zzvault-1.pdf' }], values: {} } } })}')`);
  root(`mkdir -p /var/www/html/${ATT} && printf 'tajny projekt' > /var/www/html/${ATT}/zzvault-1.pdf && chown -R www-data:www-data /var/www/html/${ATT}`);
};
const fileNames = () => sql("SELECT a.name, p.extra_options FROM #__gridbox_store_product_attachments AS a, #__gridbox_store_order_products AS p WHERE a.filename = 'zzvault-1.pdf' AND p.title = 'ZZVAULT'")[0];
/** the vault's lock held by another connection, which runs the query and lets go */
const holdLock = (seconds, query) => {
  const php = 'require "/var/www/html/configuration.php"; $c = new JConfig(); $p = new PDO("mysql:host=" . $c->host . ";dbname=" . $c->db . ";charset=utf8mb4", $c->user, $c->password);'
    + ` $l = $p->quote(substr("mertools_vault_" . md5("/var/www/html|" . $c->dbprefix), 0, 64)); echo $p->query("SELECT GET_LOCK($l, 5)")->fetchColumn(), "\n"; usleep(${seconds * 1e6});`
    + ' $p->exec(str_replace("#__", $c->dbprefix, stream_get_contents(STDIN))); $p->query("SELECT RELEASE_LOCK($l)");';
  const child = spawn('docker', ['exec', '-i', C, 'php', '-r', php]);
  child.stdin.end(query);
  return { held: new Promise((r) => child.stdout.once('data', (d) => r(String(d).trim() === '1'))), done: new Promise((r) => child.once('close', r)) };
};
const cleanup = () => {
  const list = sql("SELECT id FROM #__gridbox_store_orders WHERE order_number LIKE 'ZZVAULT%'").map((r) => r[0]).join(',');
  root(`cd /var/www/html; [ ! -d ${ATT}.away ] || mv ${ATT}.away ${ATT}; rm -f /tmp/zzvault.*; rm -f /var/www/html/${ATT}/zzvault-1.pdf; rmdir /var/www/html/${ATT} 2>/dev/null || true`);
  sql("DELETE FROM #__gridbox_store_product_attachments WHERE filename = 'zzvault-1.pdf'");
  if (list) {
    ['#__gridbox_store_cart_attachments_map', '#__gridbox_store_order_products'].forEach((t) => sql(`DELETE FROM ${t} WHERE order_id IN (${list})`));
    [INFO, '#__gridbox_email_delay', '#__gridbox_store_bookings'].forEach((t) => sql(`DELETE FROM ${t} WHERE order_id IN (${list})`));
    sql(`DELETE FROM #__gridbox_store_orders WHERE id IN (${list})`);
  }
  sql('DELETE FROM #__gridbox_store_user_info WHERE user_id IN (990001, 990002)');
  try { sql('DELETE FROM #__gridbox_store_subscriptions WHERE user_id = 990002'); } catch (e) { /* none */ }
  if (FORMS) {
    const f = sql("SELECT id FROM #__baforms_forms WHERE title = 'ZZVAULT'").map((r) => r[0]).join(',');
    if (f) {
      ['#__baforms_items', '#__baforms_submissions', '#__baforms_submissions_attachments'].forEach((t) => sql(`DELETE FROM ${t} WHERE form_id IN (${f})`));
      sql(`DELETE FROM #__baforms_forms WHERE id IN (${f})`);
      f.split(',').forEach((id) => root(`rm -rf /var/www/html/images/baforms/uploads/form-${Number(id)}`));
    }
  }
};

run(async ({ login }) => {
  if (sql("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name LIKE '%mertools_vault'")[0][0] > 0
    && sql("SELECT COUNT(*) FROM #__mertools_vault WHERE source <> 'meta' OR ref = 'key'")[0][0] > 0) throw new Error('This copy has a key or data in its vault already');
  const page = await login('light');
  page.setDefaultTimeout(10000);
  if (process.argv.includes('--install')) await install(page);
  cleanup();
  try { sql('DELETE FROM #__mertools_vault'); } catch (e) { /* no table yet */ }
  const before = hash();
  const other = 'mtvault' + crypto.randomBytes(3).toString('hex');
  const otherPass = crypto.randomBytes(16).toString('hex');
  cli('user:add', '--username=' + other, '--name=MerTools test', '--password=' + otherPass, '--email=' + other + '@example.invalid', '--usergroup=Administrator');
  let off = false;
  let logged = 0;
  let formsParams = null;
  /** a request of the panel or of a list, as its script sends it */
  const ask = (action, data = {}) => page.evaluate(async ([action, data]) => {
    const fd = new FormData();
    const cfg = document.getElementById('mertools-reveal-config');
    const panel = document.querySelector('[data-mt-vault]');
    fd.append(JSON.parse(cfg ? cfg.textContent : panel.dataset.mtVault).token, '1');
    fd.append('mertools_action', action);
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    const r = await fetch('index.php', { method: 'POST', body: fd });
    if ((r.headers.get('Content-Type') || '').includes('octet')) return { file: Array.from(new Uint8Array(await r.arrayBuffer())) };
    return r.json();
  }, [action, data]);
  const panel = async () => {
    await page.goto(ADMIN + 'index.php?option=com_mertools&view=page&page=vault');
    await page.waitForSelector('.mt-vault button');
  };
  const list = async () => {
    await page.goto(ADMIN + 'index.php?option=com_gridbox&view=orders');
    await page.waitForSelector('#toolbar-mt-reveal button');
  };
  try {
    order('done', 'completed', 1);
    order('fresh', 'new', 1);
    order('old', 'new', 40);
    order('ten', 'new', 10);
    order('mail', 'completed', 1);
    order('booked', 'completed', 40);
    orderFile(orders.done);
    logged = Number(sql('SELECT COALESCE(MAX(id), 0) FROM #__action_logs')[0][0]);
    sql(`INSERT INTO #__gridbox_email_delay (order_id, notification, created) VALUES (${orders.mail}, 'mt-test', NOW())`);
    sql(`INSERT INTO #__gridbox_store_bookings (order_id, product_id, start_date) VALUES (${orders.booked}, 0, DATE_FORMAT(DATE_ADD(NOW(), INTERVAL 9 DAY), '%Y-%m-%d'))`);
    sql("INSERT INTO #__gridbox_store_user_info (user_id, customer_id, value) VALUES (990001, 9001, 'Jan'), (990002, 9001, 'Ewa')");
    sql("INSERT INTO #__gridbox_store_subscriptions (user_id, product_id, action, user_groups, date, expires) VALUES (990002, 0, '', '', '2026-01-01', '2030-01-01')");

    // the panel
    await panel();
    const inputs = page.locator('.mt-vault input[type="password"]');
    const create = async (a, b) => {
      await inputs.nth(0).fill(a);
      await inputs.nth(1).fill(b);
      await page.click('.mt-vault .btn-primary');
      await page.waitForFunction(() => document.querySelector('.mt-vault pre') || document.querySelector('.mt-vault .alert-danger'));
    };
    const danger = () => page.locator('.mt-vault .alert-danger').count();
    await create('nineteen characters', 'nineteen characters');
    check('a password of 19 characters refused', await danger() === 1);
    await create('aaaaaaaaaabbbbbbbbbbcc', 'aaaaaaaaaabbbbbbbbbbcc');
    check('a long one of the same few characters too', await danger() === 1);
    await create('Correct-Horse Battery Staple 1', 'Correct-Horse Battery Staple 1');
    check('…and the example of the page linked to', await danger() === 1);
    check('the link to it and what encryption changes shown first', await page.locator('.mt-vault a[href="https://www.explainxkcd.com/wiki/index.php/936:_Password_Strength"][target="_blank"]').count() === 1 && await page.locator('.mt-vault .alert-warning').count() === 1);
    if (process.env.MT_SHOT) await page.screenshot({ path: process.env.MT_SHOT + '-setup.png' });
    await create(PASS, PASS + 'x');
    check('two different ones refused', await danger() === 1);
    await create(otherPass, otherPass);
    check('the password of an administrator\'s account refused', await danger() === 1 && !(await page.$('.mt-vault pre')));
    await create(PASS, PASS);
    const recovery = (await page.textContent('.mt-vault pre')).trim();
    check('the recovery key shown', recovery.replace(/[^0-9a-f]/g, '').length === 64);
    check('nothing starts before it is saved', await page.locator('.mt-vault .btn-primary').isDisabled() && (await ask('vault_run')).success === false && sealed(orders.done) === 0);
    // another administrator makes a key meanwhile: the one saved here is not the one in the database
    const kept = sql("SELECT sealed FROM #__mertools_vault WHERE source = 'meta' AND ref = 'key'")[0][0];
    await ask('vault_setup', { new: 'another password for 77' });
    await page.check('.mt-vault input[type="checkbox"]');
    page.once('dialog', (d) => d.dismiss());
    await page.click('.mt-vault .btn-primary');
    check('asked before it is turned on; cancelled: not on', (await ask('vault_status')).state === 'none' && await page.locator('.mt-vault pre').count() === 1);
    page.on('dialog', (d) => d.accept());
    await page.click('.mt-vault .btn-primary');
    await page.waitForSelector('.mt-vault .alert-danger');
    check('a key made by somebody else meanwhile is not turned on', (await ask('vault_run')).success === false);
    sql(`UPDATE #__mertools_vault SET sealed = CONVERT(UNHEX('${Buffer.from(kept).toString('hex')}') USING utf8mb4) WHERE source = 'meta' AND ref = 'key'`);
    await page.click('.mt-vault .btn-primary');
    await page.waitForSelector('.mt-vault .alert-success');
    check('a second key refused', (await ask('vault_setup', { new: 'another password for 77' })).success === false);
    const stored = JSON.stringify(sql("SELECT sealed FROM #__mertools_vault WHERE source = 'meta'"));
    check('neither the password nor the key in the database', !stored.includes(PASS) && !stored.includes(Buffer.from(recovery.replace(/[^0-9a-f]/g, ''), 'hex').toString('base64')));

    // the first round answered as one cut half-way: the progress counts orders and submissions together
    await page.route(/mertools_action=vault_run/, (route) => route.fulfill({ json: { success: true, state: 'on',
      result: { orders: 1, forms: 1, files: 0, errors: 0, done: false }, stats: { orders: 52, ordersPlain: 95, forms: 91, formsPlain: 9 } } }), { times: 1 });
    await page.evaluate(() => {
      const note = document.querySelector('.mt-vault [role="status"]');
      window.mtNotes = [];
      new MutationObserver(() => window.mtNotes.push(note.textContent)).observe(note, { childList: true });
    });
    await page.click('.mt-vault .btn-primary');
    await page.waitForFunction(() => document.querySelector('.mt-vault [role="status"] .alert-success, .mt-vault [role="status"] .alert-warning'), null, { timeout: 120000 });
    const notes = await page.evaluate(() => window.mtNotes);
    check('the progress: encrypted of all, orders and submissions together', notes.some((n) => n.endsWith(' 143 / 247')), JSON.stringify(notes));
    if (process.env.MT_SHOT) await page.screenshot({ path: process.env.MT_SHOT + '-panel.png' });
    const masked = { 'First name': 'Ż*****', 'Last name': 'K*****', Email: '*****', Phone: '*****', Address: '*****', Country: people[5][3], Zgoda: 'tak', Delivery: '*****', 'Email 2': '*****' };
    check('a finished order masked, its country and consent as they were', JSON.stringify(values(orders.done)) === JSON.stringify(masked), JSON.stringify(values(orders.done)));
    const [fname, fextra] = fileNames();
    check('the file of an order sealed, its name masked in both places', root(`head -c 8 /var/www/html/${ATT}/zzvault-1.pdf`) === 'MTVAULT1' && fname === '*****.pdf' && fextra.includes('*****.pdf') && !fextra.includes('Kowalska'), fname + fextra);
    check('a round after it finds nothing more to seal, a field met twice included', ((r) => r.success && r.result.done && r.result.orders === 0)(await ask('vault_run')));
    check('an order over 30 days old too', values(orders.old).Email === '*****');
    // the days set: an order ten days old is due after 9 days, not after 30
    check('an order ten days old not yet', values(orders.ten).Email === people[2][3]);
    setParam('vault_days', 9);
    const nine = await ask('vault_run');
    check('…with 9 days set it is, one of yesterday not', nine.stats.days === 9 && values(orders.ten).Email === '*****' && values(orders.fresh).Email === people[2][3], JSON.stringify(nine));
    setParam('vault_days', '');
    check('the field of the days left empty: 30 again', (await ask('vault_status')).stats.days === 30);
    setParam('vault_days', 30);
    check('a new one not', values(orders.fresh).Email === people[2][3]);
    check('nor one with an e-mail waiting, nor with a booking to come', values(orders.mail).Email === people[2][3] && values(orders.booked).Email === people[2][3]);
    check('what Gridbox remembered of a customer gone, of one with a subscription kept',
      sql('SELECT user_id FROM #__gridbox_store_user_info WHERE user_id IN (990001, 990002)').join() === '990002');
    check('nothing of the customer in the clear in the vault', !/aneta|600 100|Długa/.test(JSON.stringify(sql(`SELECT * FROM #__mertools_vault WHERE parent = ${orders.done}`))));

    // the attachments not writable: an error told, the customer's data sealed all the same
    const folder = `/var/www/html/${ATT}`;
    const whole = (await ask('vault_status')).stats;
    sql(`UPDATE ${INFO} SET value = 'nowa@example.invalid' WHERE order_id = ${orders.done} AND title = 'Email 2'`);
    sql("UPDATE #__gridbox_store_product_attachments SET name = 'Projekt Kowalska.pdf' WHERE filename = 'zzvault-1.pdf'");
    root(`cp -p ${folder}/zzvault-1.pdf /tmp/zzvault.sealed; printf 'tajny projekt' > ${folder}/zzvault-1.pdf; chown root ${folder}; chmod 755 ${folder}`);
    const stuck = await ask('vault_run');
    check('a file that cannot be sealed is an error, the data of its order sealed all the same', stuck.result.errors > 0 && values(orders.done)['Email 2'] === '*****', JSON.stringify(stuck.result));
    check('…and that order counts as waiting', stuck.stats.orders === whole.orders - 1 && stuck.stats.ordersPlain === whole.ordersPlain + 1, JSON.stringify([whole, stuck.stats]));
    root(`cat /tmp/zzvault.sealed > ${folder}/zzvault-1.pdf; rm /tmp/zzvault.sealed; chown www-data ${folder}`);
    check('…sealed when it can be', (await ask('vault_run')).result.errors === 0 && fileNames()[0] === '*****.pdf');

    // Gridbox's own list, answer and export
    await list();
    const native = await page.evaluate(async (id) => {
      const fd = new FormData();
      fd.append('id', id);
      fd.append(JSON.parse(document.getElementById('mertools-reveal-config').textContent).token, '1');
      return (await fetch('index.php?option=com_gridbox&task=orders.getOrder', { method: 'POST', body: fd })).text();
    }, orders.done);
    check('Gridbox\'s window of the order: masks and the amount', native.includes('K*****') && native.includes('123.45') && !native.includes('zaneta@'), native.slice(0, 200));

    // shown for the password
    const tick = (id) => page.evaluate((id) => { const b = document.querySelector(`input[name="cid[]"][value="${id}"]`); b.checked = true; }, id);
    await tick(orders.done);
    await tick(orders.fresh);
    await page.click('#toolbar-mt-reveal button');
    await page.fill('#mt-reveal-password', 'wrong password 11');
    await page.keyboard.press('Enter');
    await page.waitForFunction(() => { const b = document.querySelector('#mt-reveal .btn-primary'); return b && !b.disabled; });
    check('a wrong password opens nothing', await page.locator('.mt-reveal-item').count() === 0);
    await page.fill('#mt-reveal-password', PASS);
    await page.keyboard.press('Enter');
    await page.waitForSelector('.mt-reveal-item');
    const text = await page.textContent('#mt-reveal');
    check('the right one shows both orders', await page.locator('.mt-reveal-item').count() === 2 && text.includes('Kowalska-Nowak') && text.includes('ul. Długa 5 "b" <m. 3>') && text.includes('Poland, Łódzkie') && text.includes('123.45 zł'), text.slice(0, 400));
    if (process.env.MT_SHOT) await page.screenshot({ path: process.env.MT_SHOT + '-show.png' });
    const [ofile] = await Promise.all([page.waitForEvent('download'), page.click('.mt-reveal-item button')]);
    check('the file of the order downloaded as it was sent', ofile.suggestedFilename() === 'Projekt Kowalska.pdf' && require('fs').readFileSync(await ofile.path(), 'utf8') === 'tajny projekt');
    check('…not with the rights of the other list', (await ask('vault_file', { type: 'forms', path: ATT + '/zzvault-1.pdf', password: PASS })).success === false);
    root(`cp -p /var/www/html/${ATT}/zzvault-1.pdf /tmp/zzvault.bak; truncate -s -3 /var/www/html/${ATT}/zzvault-1.pdf`);
    check('…a damaged one is an error, not a part of a file', (await ask('vault_file', { type: 'orders', path: ATT + '/zzvault-1.pdf', password: PASS })).success === false);
    root(`cat /tmp/zzvault.bak > /var/www/html/${ATT}/zzvault-1.pdf; rm /tmp/zzvault.bak`);
    await page.locator('#mt-reveal .btn-secondary').last().click();
    await page.waitForSelector('#mt-reveal', { state: 'detached', timeout: 2000 }).catch(() => {}); // the close event comes a moment after the click
    const left = [await page.locator('#mt-reveal').count(), (await page.content()).indexOf('+48 600 100 200')];
    check('closed: nothing of it left on the page', left.join() === '0,-1', left.join());

    // the export
    await page.click('#toolbar-mt-reveal-export button');
    await page.fill('#mt-reveal-password', PASS);
    const [download] = await Promise.all([page.waitForEvent('download'), page.keyboard.press('Enter')]);
    const zipPass = (await page.textContent('.mt-reveal-zip')).trim();
    const zip = require('fs').readFileSync(await download.path());
    const csv = unzip(root, zip, zipPass);
    check('the export: AES-256, the two orders in the clear', csv.startsWith('259\n') && csv.includes('Kowalska-Nowak') && csv.includes('ZZVAULTfresh') && !csv.includes('ZZVAULTold'), csv.slice(0, 200));
    check('…not opened by another password', !unzip(root, zip, 'x').includes('Kowalska'));
    check('…nothing left in the temporary folder', root('ls /var/www/html/tmp').match(/mertools-.*zip/) === null);
    const many = await ask('vault_show', { type: 'orders', ids: [...Array.from({ length: 120 }, (_, i) => 1990000000 + i), orders.done].join(), password: PASS });
    check('the last of 121 orders ticked is shown too', many.success && many.items.length === 1, JSON.stringify(many).slice(0, 200));
    const all = await ask('vault_export', { type: 'orders', ids: '', password: PASS });
    check('the export of all orders', all.success && all.count === Number(sql('SELECT COUNT(*) FROM #__gridbox_store_orders WHERE published = 1')[0][0]), JSON.stringify(all).slice(0, 200));

    // an order edited by Gridbox: its rows deleted and added again
    const sealedAll = (await ask('vault_status')).stats;
    sql(`DELETE FROM ${INFO} WHERE order_id = ${orders.done}`);
    fields(orders.done, people.map(([c, t, type, v]) => [c, t, type, t === 'Phone' ? '700 800 900' : t === 'Delivery' ? '' : t === 'First name' ? 'Ż*****x' : t === 'Country' ? v : masked[t]]));
    const edited = (await ask('vault_status')).stats;
    check('an order changed since it was sealed counts once, as waiting', edited.orders === sealedAll.orders - 1 && edited.ordersPlain === sealedAll.ordersPlain + 1, JSON.stringify([sealedAll, edited]));
    await ask('vault_run');
    const again = await ask('vault_show', { type: 'orders', ids: orders.done, password: PASS });
    const now = Object.fromEntries(again.items[0].fields);
    check('after an edit: the new phone, everything else as it was', now.Phone === '700 800 900' && now['First name'] === 'Żaneta' && now.Email === people[2][3] && now.Delivery === 'Kurier' && now['Email 2'] === 'nowa@example.invalid' && now.Address === people[4][3], JSON.stringify(now));
    check('…and masked again', values(orders.done).Phone === '*****' && values(orders.done).Delivery === '*****' && values(orders.done)['First name'] === 'Ż*****');

    // rights and tries
    const bare = await page.evaluate(async (id) => {
      const fd = new FormData();
      Object.entries({ mertools_action: 'vault_show', type: 'orders', ids: id, password: 'x' }).forEach(([k, v]) => fd.append(k, v));
      return (await fetch('index.php', { method: 'POST', body: fd })).status;
    }, orders.done);
    check('without the form token refused', bare === 403, String(bare));
    for (let i = 0; i < 5; i++) await ask('vault_show', { type: 'orders', ids: orders.done, password: 'wrong ' + i });
    check('after five wrong passwords also the right one waits', (await ask('vault_show', { type: 'orders', ids: orders.done, password: PASS })).success === false);
    sql("DELETE FROM #__mertools_vault WHERE source = 'meta' AND ref = 'fails'");
    check('the tries and the openings in the User Actions Log',
      Number(sql(`SELECT COUNT(DISTINCT message_language_key) FROM #__action_logs WHERE id > ${logged} AND extension = 'plg_system_mertools.vault' AND message_language_key IN (${['REFUSED', 'SHOWN', 'EXPORTED'].map((k) => `'PLG_SYSTEM_MERTOOLS_ACTIONLOG_VAULT_${k}'`).join()})`)[0][0]) === 3);

    // a new password with the recovery key
    check('a new password by the recovery key', (await ask('vault_password', { password: recovery, new: PASS + ' nowe' })).success === true);
    check('…the old one no more', (await ask('vault_show', { type: 'orders', ids: orders.done, password: PASS })).success === false);
    check('…the new one opens what was sealed before', ((await ask('vault_show', { type: 'orders', ids: orders.done, password: PASS + ' nowe' })).items || [{ fields: [] }])[0].fields.length > 5);

    // the rounds after a page of the site: an order finished only now waits for the second
    const round = async () => {
      root("find /var/www/html -name mertools-vault-tick -exec sh -c 'echo 0 > \"$1\"; touch -d 2020-01-01 \"$1\"' _ {} \\;");
      sql("DELETE FROM #__mertools_vault WHERE source = 'meta' AND ref = 'last'");
      await fetch(URL_ + '/index.php?mt=' + Math.random()).then((r) => r.text());
      // the round writes the note as its last step
      for (let i = 0; i < 60 && !sql("SELECT 1 FROM #__mertools_vault WHERE source = 'meta' AND ref = 'last'").length; i++) await new Promise((r) => setTimeout(r, 250));
    };
    await round();
    sql(`UPDATE #__gridbox_store_orders SET status = 'completed' WHERE id = ${orders.fresh}`);
    await round();
    check('a round leaves an order finished only now', values(orders.fresh).Email === people[2][3]);
    await round();
    check('…the next one seals it', values(orders.fresh).Email === '*****', JSON.stringify(values(orders.fresh)));

    // a page kept by MerTools' cache ends the request early: the round comes after it too
    setParam('speed_cache', '1');
    const kept2 = () => fetch(URL_ + '/index.php').then(async (r) => { await r.text(); return r.headers.get('x-mertools-cache'); });
    await kept2();
    await kept2();
    root("find /var/www/html -name mertools-vault-tick -exec sh -c 'echo 0 > \"$1\"; touch -d 2020-01-01 \"$1\"' _ {} \\;");
    sql("DELETE FROM #__mertools_vault WHERE source = 'meta' AND ref = 'last'");
    const hit = await kept2();
    for (let i = 0; i < 40 && !sql("SELECT 1 FROM #__mertools_vault WHERE source = 'meta' AND ref = 'last'").length; i++) await new Promise((r) => setTimeout(r, 250));
    check('a round after a page from the cache', hit === 'HIT' && sql("SELECT 1 FROM #__mertools_vault WHERE source = 'meta' AND ref = 'last'").length === 1, String(hit));
    setParam(null);

    // Balbooa Forms: a form really sent, with a file
    if (FORMS) {
      const cols = sql('SHOW COLUMNS FROM #__baforms_forms').filter((c) => c[2] === 'NO' && c[4] === null && c[0] !== 'id' && c[0] !== 'title');
      sql(`INSERT INTO #__baforms_forms (title, published${cols.map((c) => ', `' + c[0] + '`').join('')}) VALUES ('ZZVAULT', 1${cols.map((c) => (/int/.test(c[1]) ? ', 0' : ", ''")).join('')})`.replace('published, `published`', 'published'));
      const form = Number(sql("SELECT id FROM #__baforms_forms WHERE title = 'ZZVAULT'")[0][0]);
      const item = (type, options) => {
        sql(`INSERT INTO #__baforms_items (form_id, column_id, settings, custom, options, parent, \`key\`, type) VALUES (${form}, 0, '', '', CONVERT(UNHEX('${Buffer.from(JSON.stringify(options)).toString('hex')}') USING utf8mb4), '', 'baform-${type}${Math.random()}', '${type}')`);
        return Number(sql(`SELECT MAX(id) FROM #__baforms_items WHERE form_id = ${form}`)[0][0]);
      };
      const name = item('input', { title: 'Imię i nazwisko', type: 'text' });
      const phone = item('phone', { title: 'Telefon' });
      const upload = item('upload', { title: 'CV', types: 'txt' });
      const submit = item('submit', { title: '', database: true, honeypot: false, recaptcha: '', limit: {}, notifications: { enable: false }, reply: { enable: false }, onclick: 'message', message: 'ok', php: '' });
      const site = await page.context().browser().newContext();
      const visitor = await site.newPage();
      await visitor.goto(URL_ + '/');
      const sent = await visitor.evaluate(async ([form, name, phone, upload, submit]) => {
        const post = async (task, data) => {
          const fd = new FormData();
          const token = await (await fetch('/index.php?option=com_baforms&task=form.getFormToken')).text();
          fd.append(token.trim(), '1');
          Object.entries(data).forEach(([k, v]) => fd.append(k, v));
          return (await fetch('/index.php?option=com_baforms&task=form.' + task, { method: 'POST', body: fd })).text();
        };
        const file = await post('uploadAttachmentFile', { file: new File(['tajne CV'], 'CV Jan Nowak.txt', { type: 'text/plain' }), id: form, field_id: upload });
        const answer = await post('message', { 'form-id': form, 'submit-btn': submit, [name]: 'Jan Nowak', [phone]: '+48 600 700 800', [upload]: '[' + file + ']' });
        return { file, answer };
      }, [form, name, phone, upload, submit]);
      for (let i = 0; i < 40 && !sql(`SELECT 1 FROM #__mertools_vault AS v INNER JOIN #__baforms_submissions AS s ON s.id = v.parent WHERE v.source = 'name' AND s.form_id = ${form}`).length; i++) await new Promise((r) => setTimeout(r, 250));
      const row = sql(`SELECT id, message FROM #__baforms_submissions WHERE form_id = ${form}`)[0] || [0, ''];
      const answers = row[1] ? JSON.parse(row[1]).map((f) => f.message) : [];
      check('a form sent is masked as soon as it is saved', answers.includes('J***** N*****') && !row[1].includes('600'), JSON.stringify([sent, row]).slice(0, 600));
      const att = sql(`SELECT id, name, filename FROM #__baforms_submissions_attachments WHERE submission_id = ${row[0]}`)[0] || [];
      check('…and the name of its file', att[1] === '*****.txt', JSON.stringify(att));
      // cut half-way: sealed but not masked yet, then masked but not noted
      const plain = Buffer.from(row[1].replace('J***** N*****', 'Jan Nowak').replace('"*****"', '"+48 600 700 800"')).toString('hex');
      const waiting = (await ask('vault_status')).stats.formsPlain;
      const half = async (set) => {
        // the entry of a submission deleted since, not forgotten yet: it must not stand for the one that waits
        sql("INSERT INTO #__mertools_vault (source, ref, parent, mask, sealed) VALUES ('form', '4000000000', 4000000000, '1', '')");
        if (set) sql(`UPDATE #__baforms_submissions SET message = CONVERT(UNHEX('${set}') USING utf8mb4) WHERE id = ${row[0]}`);
        sql(`UPDATE #__mertools_vault SET mask = '' WHERE source = 'form' AND ref = '${row[0]}'`);
        const cut = (await ask('vault_status')).stats;
        check('a submission cut half-way counts once, as waiting', cut.formsPlain === waiting + 1 && cut.forms + cut.formsPlain === Number(sql('SELECT COUNT(*) FROM #__baforms_submissions')[0][0]), JSON.stringify(cut));
        await ask('vault_run');
        return sql(`SELECT s.message, v.mask FROM #__baforms_submissions AS s INNER JOIN #__mertools_vault AS v ON v.source = 'form' AND v.parent = s.id WHERE s.id = ${row[0]}`)[0];
      };
      sql(`UPDATE #__baforms_submissions_attachments SET name = 'CV Jan Nowak.txt' WHERE id = ${att[0]}`);
      check('a round cut half-way is finished by the next one', (await half(plain)).join() === row[1] + ',1' && (await half('')).join() === row[1] + ',1'
        && sql(`SELECT name FROM #__baforms_submissions_attachments WHERE id = ${att[0]}`)[0][0] === '*****.txt');
      // a file of a form still being filled in: not sealed, whatever its age, or Forms would send it sealed
      sql(`INSERT INTO #__baforms_submissions_attachments (name, filename, form_id, submission_id, session_id, field_id, date) VALUES ('Umowa.txt', 'zz-open.txt', ${form}, 0, '', 0, NOW())`);
      root(`printf 'jeszcze nie' > /var/www/html/images/baforms/uploads/form-${form}/zz-open.txt; touch -d '1 hour ago' /var/www/html/images/baforms/uploads/form-${form}/zz-open.txt`);
      const disk = `/var/www/html/images/baforms/uploads/form-${form}/${att[2]}`;
      check('…the file itself not before its e-mails are out', root(`cat ${disk}`) === 'tajne CV');
      root(`touch -d '1 hour ago' ${disk}`);
      await ask('vault_run');
      check('the file sealed later', root(`head -c 8 ${disk}`) === 'MTVAULT1');
      check('…one of a form not sent yet not', root(`cat /var/www/html/images/baforms/uploads/form-${form}/zz-open.txt`) === 'jeszcze nie');
      await page.goto(ADMIN + 'index.php?option=com_baforms&view=submissions');
      await page.waitForSelector('#toolbar-mt-reveal button');
      await tick(row[0]);
      await page.click('#toolbar-mt-reveal button');
      await page.fill('#mt-reveal-password', PASS + ' nowe');
      await page.keyboard.press('Enter');
      await page.waitForSelector('.mt-reveal-item');
      const shown = await page.textContent('#mt-reveal');
      check('the submission shown for the password', shown.includes('Jan Nowak') && shown.includes('+48 600 700 800') && shown.includes('CV Jan Nowak.txt'), shown);
      const [dl] = await Promise.all([page.waitForEvent('download'), page.click('.mt-reveal-item button')]);
      check('its file downloaded as it was sent', dl.suggestedFilename() === 'CV Jan Nowak.txt' && require('fs').readFileSync(await dl.path(), 'utf8') === 'tajne CV');
      check('no other file of the site for the password', (await ask('vault_file', { type: 'forms', path: 'configuration.php', password: PASS + ' nowe' })).success === false
        && (await ask('vault_file', { type: 'forms', path: `images/baforms/uploads/form-${form}/../../../../configuration.php`, password: PASS + ' nowe' })).success === false);
      const raw = await page.evaluate(async (id) => {
        const fd = new FormData();
        fd.append('data', id);
        fd.append(JSON.parse(document.getElementById('mertools-reveal-config').textContent).token, '1');
        return (await fetch('index.php?option=com_baforms&view=submissions&task=submissions.exportCSV', { method: 'POST', body: fd })).json();
      }, row[0]);
      const tmp = root(`cat /var/www/html/tmp/${String(raw.message).replace(/[^\w.-]/g, '')}; rm -f /var/www/html/tmp/${String(raw.message).replace(/[^\w.-]/g, '')}`);
      check('Forms\' own export: masks only', tmp.includes('J***** N*****') && !/Nowak|600/.test(tmp), tmp);
      check('no file of a form with the rights to orders only', (await ask('vault_file', { type: 'orders', path: disk.replace('/var/www/html/', ''), password: PASS + ' nowe' })).success === false);

      // encryption turned off while a form just sent waits for the lock
      const key = sql("SELECT sealed FROM #__mertools_vault WHERE source = 'meta' AND ref = 'key'")[0][0];
      const setKey = (json) => `UPDATE #__mertools_vault SET sealed = CONVERT(UNHEX('${Buffer.from(json).toString('hex')}') USING utf8mb4) WHERE source = 'meta' AND ref = 'key'`;
      sql(`INSERT INTO #__baforms_submissions (title, message, form_id, user_id, user_ip, date_time) VALUES ('ZZVAULT', '[{"title":"Name","message":"Ewa Nowak","type":"input","field_id":1}]', ${form}, 0, '', NOW())`);
      const lock = holdLock(1.5, setKey(JSON.stringify({ ...JSON.parse(key), active: false })));
      const held = await lock.held;
      await fetch(URL_ + '/index.php?option=com_baforms', { method: 'POST' }).then((r) => r.text());
      await lock.done;
      await new Promise((r) => setTimeout(r, 700));
      const late = () => sql(`SELECT message FROM #__baforms_submissions WHERE form_id = ${form} AND id <> ${row[0]}`)[0][0];
      check('nothing sealed with a key turned off meanwhile', held && late().includes('Ewa Nowak'), late());
      sql(setKey(key));
      await fetch(URL_ + '/index.php?option=com_baforms', { method: 'POST' }).then((r) => r.text());
      for (let i = 0; i < 20 && late().includes('Ewa'); i++) await new Promise((r) => setTimeout(r, 200));
      check('…with a key turned on it is', !late().includes('Ewa'), late());
      // (kept for the return of everything)
      orders.form = [form, row[0], disk];
    }

    // deleted with its order
    sql(`DELETE FROM ${INFO} WHERE order_id = ${orders.old}`);
    sql(`DELETE FROM #__gridbox_store_orders WHERE id = ${orders.old}`);
    await ask('vault_run');
    check('an order deleted in Gridbox: its data gone from the vault, others kept', sealed(orders.old) === 0 && sealed(orders.done) === 7, `${sealed(orders.old)} ${sealed(orders.done)}`);

    // back in the clear
    await panel();
    check('a wrong password does not decrypt everything', (await ask('vault_off', { password: 'wrong password 1' })).success === false && sealed(orders.done) === 7);
    if (FORMS) {
      // the folder of the files changed in Forms' settings: those in the old one are put back too
      formsParams = sql("SELECT params FROM #__extensions WHERE element = 'com_baforms' AND type = 'component'")[0][0];
      setForms(JSON.stringify({ ...JSON.parse(formsParams || '{}'), uploads_storage: 'images/mt-other' }));
      const moved = await ask('vault_show', { type: 'forms', ids: orders.form[1], password: PASS + ' nowe' });
      const got = await ask('vault_file', { type: 'forms', path: moved.items[0].files[0][1], password: PASS + ' nowe' });
      check('a file left in the folder of before is still downloaded', Buffer.from(got.file || []).toString() === 'tajne CV', JSON.stringify([moved, got]).slice(0, 300));
    }
    // Gridbox saving the order at that moment: its fields deleted, not added again yet
    const rows = sql(`SELECT customer_id, title, type, value, order_list FROM ${INFO} WHERE order_id = ${orders.done} ORDER BY id`);
    sql(`DELETE FROM ${INFO} WHERE order_id = ${orders.done}`);
    const everything = async () => {
      let r;
      do { r = await ask('vault_off', { password: PASS + ' nowe' }); } while (r.success && !r.result.done);
      return r;
    };
    // …and a folder of attachments out of reach at that moment
    root(`mv ${folder} ${folder}.away`);
    const uploads = FORMS && orders.form[2].replace(/\/[^/]+$/, '');
    if (FORMS) root(`chown root ${uploads}; chmod 700 ${uploads}`);
    const early = await everything();
    const fields2 = Number(sql(`SELECT COUNT(*) FROM #__mertools_vault WHERE source = 'info' AND parent = ${orders.done}`)[0][0]);
    check('fields and folders missing for a moment: told, the key and the originals kept', early.success && early.state === 'off' && early.result.errors >= (FORMS ? 9 : 8) && fields2 === 7
      && Number(sql("SELECT COUNT(*) FROM #__mertools_vault WHERE source = 'file'")[0][0]) === 1, JSON.stringify([early, fields2]));
    root(`mv ${folder}.away ${folder}`);
    if (FORMS) root(`chown www-data ${uploads}; chmod 755 ${uploads}`);
    sql(`INSERT INTO ${INFO} (order_id, customer_id, cart_id, title, type, value, invoice, options, order_list) VALUES ${rows.map(([c, t, type, v, l]) => `(${orders.done}, ${c}, 0, '${t}', '${type}', '${v}', 1, '{}', ${l})`).join()}`);
    // a field Gridbox did not add again: given up only after some minutes
    sql(`DELETE FROM ${INFO} WHERE order_id = ${orders.done} AND title = 'Delivery'`);
    const waits = await everything();
    check('a field still not there keeps the key', waits.state === 'off' && waits.result.errors === 1, JSON.stringify(waits));
    sql(`UPDATE #__mertools_vault SET sealed = REGEXP_REPLACE(sealed, ':[0-9]+', ':1000') WHERE source = 'meta' AND ref = 'missing'`);
    const end = await everything();
    off = end.success && !end.result.errors;
    check('…minutes later it is given up: everything decrypted, the key gone', off && end.state === 'none' && Number(sql("SELECT COUNT(*) FROM #__mertools_vault WHERE source <> 'meta'")[0][0]) === 0, JSON.stringify(end));
    const back = values(orders.done);
    check('the order of the test as the customer gave it, with the new phone', back['Last name'] === 'Kowalska-Nowak' && back.Address === people[4][3] && back.Phone === '700 800 900' && back['Email 2'] === 'nowa@example.invalid', JSON.stringify(back));
    const [bname, bextra] = fileNames();
    check('…its file too, and the name in both places', root(`cat /var/www/html/${ATT}/zzvault-1.pdf`) === 'tajny projekt' && bname === 'Projekt Kowalska.pdf' && bextra.includes('Projekt Kowalska.pdf'), bname + bextra);
    if (FORMS && orders.form) {
      const [, id, disk] = orders.form;
      check('the submission and its file too', sql(`SELECT message FROM #__baforms_submissions WHERE id = ${id}`)[0][0].includes('Jan Nowak') && root(`cat ${disk}`) === 'tajne CV'
        && sql(`SELECT name FROM #__baforms_submissions_attachments WHERE submission_id = ${id}`)[0][0] === 'CV Jan Nowak.txt');
    }
  } finally {
    setParam(null);
    if (formsParams !== null) setForms(formsParams);
    // stopped half-way: the copy's own orders not left sealed
    for (const password of off ? [] : [PASS, PASS + ' nowe']) {
      try {
        await panel();
        let end;
        do { end = await ask('vault_off', { password }); } while (end.success && !end.result.done);
        off = off || (end.success && !end.result.errors);
      } catch (e) { /* told below */ }
    }
    cleanup();
    sql(`DELETE FROM #__user_profiles WHERE user_id IN (SELECT id FROM #__users WHERE username = '${other}')`);
    cli('user:delete', '--username=' + other);
    if (off) check('the copy\'s own orders as before, to the letter', hash() === before, `${before} ${hash()}`);
    else console.log('!! the vault of the copy still holds its data: decrypt it in the panel');
  }
});

/** a setting of MerTools; null: the settings as the copy had them */
function setParam(name, value) {
  const params = name === null ? OWN : JSON.stringify({ ...JSON.parse(OWN || '{}'), [name]: value });
  sql(`UPDATE #__extensions SET params = CONVERT(UNHEX('${Buffer.from(params).toString('hex')}') USING utf8mb4) WHERE ${PLUGIN}`);
}

function setForms(params) {
  sql(`UPDATE #__extensions SET params = CONVERT(UNHEX('${Buffer.from(params).toString('hex')}') USING utf8mb4) WHERE element = 'com_baforms' AND type = 'component'`);
}

/** the first file of a ZIP (its encryption method, a line, its content) read by PHP in the container */
function unzip(sh, zip, pass) {
  sh('cat > /tmp/mt-vault.b64', zip.toString('base64'));
  return sh(`php -r 'file_put_contents("/tmp/mt-vault.zip", base64_decode(file_get_contents("/tmp/mt-vault.b64"))); $z = new ZipArchive; $z->open("/tmp/mt-vault.zip"); $z->setPassword("${pass}"); echo $z->statIndex(0)["encryption_method"], "\\n", (string) @$z->getFromIndex(0);'; rm -f /tmp/mt-vault.*`);
}
