/**
 * Integration test of the Omnibus line in another currency, on a real Joomla + Gridbox in docker (the
 * test copy gbx-sitemap-test): a second currency is added to the store for the test (EUR, its own
 * rate and format), a product on sale with an Omnibus history is opened as a guest with Gridbox's
 * currency cookie, and the line must show the lowest price converted as Gridbox converts the prices
 * shown (rounded to the currency's decimals, in its format); a currency without a rate gets no line.
 * The store's settings are put back at the end.
 *
 *   node tests/integration/omnibus-currency.test.js
 *
 * Env: MT_CONTAINER (gbx-sitemap-test), MT_URL (http://127.0.0.1:18096).
 */
'use strict';
const { execFileSync } = require('child_process');
const { C, URL_, check, sql } = require('./lib');

// Gridbox 3 keeps the store's currencies in a table of its own (#__gridbox_store_currencies), Gridbox 2 in the store's settings
const THREE = /^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]);
const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
// a product on sale without versions (its item is the product itself; compared here: two collations in SQL)
const onSale = () => sql('SELECT item, product_id, lowest FROM #__mertools_omnibus WHERE sale IS NOT NULL AND lowest IS NOT NULL ORDER BY product_id LIMIT 200')
  .find((r) => String(r[0]) === String(r[1]));
// no history on this copy (Omnibus off): Omnibus on for the test, its hourly check run by a page's request (the history
// it starts removed afterwards, as the setting)
const EMPTY = !sql('SELECT 1 FROM #__mertools_omnibus LIMIT 1').length;
const TICK = '/var/www/html/administrator/cache/mertools-omnibus-tick';
const undoHistory = () => {
  sql(`UPDATE #__extensions SET params = CONVERT(UNHEX('${Buffer.from(params, 'utf8').toString('hex')}') USING utf8mb4) WHERE ${PLUGIN}`);
  if (EMPTY) { sql('DELETE FROM #__mertools_omnibus'); sql('DELETE FROM #__mertools_omnibus_log'); execFileSync('docker', ['exec', C, 'rm', '-f', TICK, TICK.replace('tick', 'next')]); }
};
let row = onSale();
if (!row && EMPTY && THREE) {
  sql(`UPDATE #__extensions SET params = JSON_SET(params, '$.shop_omnibus', '1') WHERE ${PLUGIN}`);
  execFileSync('docker', ['exec', C, 'rm', '-f', TICK]);
  execFileSync('curl', ['-s', '-o', '/dev/null', URL_ + '/']);
  row = onSale();
}
if (!row) {
  check('a product on sale with an Omnibus history (none on this copy)', false);
  undoHistory();
  process.exit(1);
}
const [product, lowest] = [Number(row[1]), Number(row[2])];
// a price as MerTools writes it (Omnibus::format()): rounded to the currency's decimals, its separators, its symbol
const format = (n, c) => {
  const [int, dec] = n.toFixed(Math.max(0, Math.min(4, Number(c.decimals ?? 2)))).split('.');
  const number = int.replace(/\B(?=(\d{3})+(?!\d))/g, c.thousand ?? ' ') + (dec ? (c.separator ?? ',') + dec : '');
  const symbol = String(c.symbol || '').trim();
  return symbol === '' ? number : String(c.position || '').includes('left') ? symbol + ' ' + number : number + ' ' + symbol;
};
const EUR = { symbol: '€', position: 'left-currency-position', thousand: '.', separator: ',', decimals: '2' };
const original = sql("SELECT `key` FROM #__gridbox_api WHERE service = 'store'")[0][0];
const hex = (text) => Buffer.from(text, 'utf8').toString('hex');
const store = JSON.parse(original);
const COLS = ['symbol', 'position', 'thousand', 'separator', 'decimals', 'default'];
const def = THREE ? Object.fromEntries(COLS.map((k, i) => [k, sql(`SELECT ${COLS.map((c) => '`' + c + '`').join(', ')} FROM #__gridbox_store_currencies WHERE published = 1 ORDER BY \`default\` DESC, order_list, id LIMIT 1`)[0][i]]))
  : store.currencies.list.find((c) => c.default) || store.currencies.list[0];
if (!THREE) {
store.currencies.list = [def,
  { ...def, code: 'EUR', ...EUR, default: false, rate: '0.2312', title: 'Euro', language: '' },
  { ...def, code: 'USD', symbol: '$', default: false, rate: '0', title: 'Dollar', language: '' }];
}
const STAMP = 'MT ' + Date.now();
const addCurrencies = () => [['EUR', EUR, '0.2312'], ['USD', { ...def, symbol: '$' }, '0']].forEach(([code, c, rate], i) => sql(`INSERT INTO #__gridbox_store_currencies
  (\`published\`, \`title\`, \`symbol\`, \`code\`, \`position\`, \`thousand\`, \`separator\`, \`decimals\`, \`default\`, \`rate\`, \`language\`, \`order_list\`)
  VALUES (1, '${STAMP} ${code}', '${c.symbol}', '${code}', '${c.position}', '${c.thousand}', '${c.separator}', '${c.decimals}', 0, '${rate}', '*', ${90 + i})`));

const page = async (currency) => {
  const res = await fetch(URL_ + '/index.php?option=com_gridbox&view=page&id=' + product, { headers: currency ? { Cookie: 'gridbox-currency=' + currency } : {} });
  const html = await res.text();
  const m = /<span class="mt-omnibus-price">([^<]*)<\/span>/.exec(html);
  return m ? m[1].replace(/&nbsp;| /g, ' ') : null;
};

(async () => {
  let fail = 0;
  const ok = (label, cond, info) => { check(label, cond, info); fail += cond ? 0 : 1; };
  try {
    if (THREE) addCurrencies();
    else sql(`UPDATE #__gridbox_api SET \`key\` = CONVERT(UNHEX('${hex(JSON.stringify(store))}') USING utf8mb4) WHERE service = 'store'`);
    const own = await page('');
    ok('the store\'s currency: the lowest price as it is, in its format', own === format(lowest, def), own + ' (want ' + format(lowest, def) + ')');
    const eur = await page('EUR');
    const want = format(Math.round(lowest * 0.2312 * 100) / 100, EUR);
    ok('in euro: converted with the rate of the list, in its format', eur === want, eur + ' (want ' + want + ')');
    ok('a currency without a rate: no line', (await page('USD')) === null);
  } finally {
    if (THREE) sql(`DELETE FROM #__gridbox_store_currencies WHERE title LIKE '${STAMP} %'`);
    else sql(`UPDATE #__gridbox_api SET \`key\` = CONVERT(UNHEX('${hex(original)}') USING utf8mb4) WHERE service = 'store'`);
    undoHistory();
  }
  ok('the store\'s settings put back', sql("SELECT `key` FROM #__gridbox_api WHERE service = 'store'")[0][0] === original);
  console.log(fail ? 'FAILED: ' + fail : 'ALL PASS');
  process.exit(fail ? 1 : 0);
})();
