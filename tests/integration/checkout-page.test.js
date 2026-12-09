/**
 * Integration test of the checkout page fixes (1.15.0), on the docker Joomla + Gridbox (the copy's
 * store: currency "zł netto", tax added to the prices): a guest with a product in the cart opens the
 * checkout — the drop-down fields of its form have the text fields' inner space at the sides and their
 * height, their arrow as far from the frame as the text, and do not stick out past them; the total says "zł brutto", the tax "zł", the net rows keep
 * "zł netto", also after another shipping is chosen (Gridbox's script changes only the amounts) and
 * after the order form is loaded again (Gridbox's reloadCheckout); with the setting off, as Gridbox.
 *
 *   node tests/integration/checkout-page.test.js [--install]
 */
'use strict';
const { URL_, check, sql, run, install } = require('./lib');

const PLUGIN = "element = 'mertools' AND folder = 'system' AND type = 'plugin'";
const params = sql(`SELECT params FROM #__extensions WHERE ${PLUGIN}`)[0][0];
const CHECKOUT = sql("SELECT alias FROM #__gridbox_system_pages WHERE type = 'checkout'")[0][0];
// a product with a price, nothing to choose before it goes into the cart
const PRODUCT = Number(sql(`SELECT MIN(p.id) FROM #__gridbox_pages p JOIN #__gridbox_store_product_data d ON d.product_id = p.id
  WHERE p.published = 1 AND p.page_category <> 'trashed' AND d.price > 0 AND (d.variations = '' OR d.variations = '{}' OR d.variations = '[]')`)[0][0]);

const THREE = /^3/.test(sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(manifest_cache, '$.version')) FROM #__extensions WHERE element = 'com_gridbox' AND type = 'component'")[0][0]);
const PAGE_ID = sql("SELECT id FROM #__gridbox_system_pages WHERE type = 'checkout'")[0][0];
// Gridbox 3 routes no alias of the checkout (its own link: view=system); the copy's product pages without a
// style fail on their own (gridboxItems not defined): the product goes into the cart from the home page
const CHECKOUT_URL = URL_ + '/' + (THREE ? 'index.php?option=com_gridbox&view=system&id=' + PAGE_ID : CHECKOUT);
const SHOP = URL_ + (THREE ? '/' : '/index.php?option=com_gridbox&view=page&id=' + PRODUCT);
// the Gridbox 3 copy's store has no "zł netto", no tax and no drop-down field: given for the test, put back after
const CURRENCY = THREE ? sql('SELECT id, symbol FROM #__gridbox_store_currencies WHERE `default` = 1 ORDER BY id LIMIT 1')[0] : null;
const TAXES = THREE ? (sql("SELECT `key` FROM #__gridbox_api WHERE service = 'taxes'")[0] || [null])[0] : null;
const fixture = { tax: 0, field: 0 };
const q = (v) => "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";

run(async ({ login }) => {
  const admin = await login('light');
  if (process.argv.includes('--install')) {
    await install(admin);
  }
  const guest = await (await admin.context().browser().newContext({ viewport: { width: 1440, height: 1000 } })).newPage();
  const look = () => guest.evaluate((three) => {
    const field = (sel) => {
      const el = document.querySelector('.ba-item-checkout-form ' + (three ? '.ba-checkout-form-field ' : '.ba-checkout-form-field-wrapper ') + sel);
      if (!el) return null;
      const s = getComputedStyle(el);
      const r = el.getBoundingClientRect();
      return { pl: s.paddingLeft, pr: s.paddingRight, h: Math.round(r.height), right: Math.round(r.right), wrap: Math.round(el.parentElement.getBoundingClientRect().right),
        appearance: s.appearance, arrow: s.backgroundImage, arrowAt: s.backgroundPosition };
    };
    const cur = {};
    // Gridbox 3: each amount and its currency one text (.ba-order-price-value), rows .ba-order-total,
    // .ba-order-tax, .ba-order-shipping, the subtotal the first row without a class of its own
    if (three) {
      document.querySelectorAll('.ba-order-summary .ba-order-row').forEach((row) => {
        const kind = (/\bba-order-(total|tax|shipping)\b/.exec(row.className) || [0, 'subtotal'])[1];
        const v = row.querySelector('.ba-order-price-value');
        if (v && !(kind in cur)) cur[kind] = v.textContent.replace(/^[\d\s.,\u00a0\u202f-]+/, '').trim();
      });
      return { input: field('input[type="text"]'), select: field('select'), cur, total: (document.querySelector('.ba-order-total .ba-order-price-value') || {}).textContent };
    }
    document.querySelectorAll('.ba-checkout-order-form-total-wrapper .ba-checkout-order-form-row').forEach((row) => {
      const c = row.querySelector('.ba-checkout-order-price-currency');
      if (c) cur[row.className.replace(/^.*ba-checkout-order-form-/, '')] = c.textContent.trim();
    });
    return { input: field('input[type="text"]'), select: field('select'), cur, total: (document.querySelector('.ba-checkout-order-form-total .ba-checkout-order-price-value') || {}).textContent };
  }, THREE);
  try {
    if (THREE) {
      if (!/netto/.test(CURRENCY[1])) sql(`UPDATE #__gridbox_store_currencies SET symbol = 'zł netto' WHERE id = ${CURRENCY[0]}`);
      if (!sql('SELECT 1 FROM #__gridbox_store_taxes WHERE published = 1').length) {
        sql("INSERT INTO #__gridbox_store_taxes (title, published, rate, location_id, order_list, shipping) VALUES ('MerTools VAT', 1, '23', 0, 1, 0)");
        fixture.tax = Number(sql("SELECT MAX(id) FROM #__gridbox_store_taxes WHERE title = 'MerTools VAT'")[0][0]);
      }
      sql(`UPDATE #__gridbox_api SET \`key\` = '{"mode":"excl"}' WHERE service = 'taxes'`);
      if (!sql("SELECT 1 FROM #__gridbox_store_customer_info WHERE type = 'dropdown'").length) {
        sql(`INSERT INTO #__gridbox_store_customer_info (title, type, required, invoice, options, order_list) VALUES
          ('MerTools topic', 'dropdown', 0, 0, '{"placeholder":"","html":"","options":["Order","Question"],"width":"100"}', 999)`);
        fixture.field = Number(sql("SELECT MAX(id) FROM #__gridbox_store_customer_info WHERE title = 'MerTools topic'")[0][0]);
      }
    }
    sql(`UPDATE #__extensions SET params = JSON_SET(params, '$.shop_checkout_fix', '1') WHERE ${PLUGIN}`);
    await guest.goto(SHOP, { waitUntil: 'load', timeout: 90000 });
    // into the cart as Gridbox's button puts it (initAddToCart.js)
    await guest.evaluate((id) => app.fetch(JUri + 'index.php?option=com_gridbox&view=editor&task=store.addProductToCart',
      { id: id, variation: '', extra_options: '{}', quantity: 2, booking: '{}' }), PRODUCT);
    await guest.goto(CHECKOUT_URL, { waitUntil: 'load', timeout: 90000 });
    let s = await look();
    check('a checkout with the product', !!s.cur.total, JSON.stringify(s.cur));
    check('drop-down field: the text fields\' space at the left', !!s.select && s.select.pl === s.input.pl && s.select.pl !== '0px', JSON.stringify(s));
    const pad = parseFloat(s.input.pl);
    // Gridbox 3 pads its drop-down fields itself, MerTools leaves them: its own look (arrow, high contrast) only on Gridbox 2
    if (!THREE) {
    check('…and at the right, with room for the arrow', s.select && parseFloat(s.select.pr) === pad + 20, JSON.stringify(s.select));
    check('…the browser\'s arrow (at the frame) replaced by a chevron in the text\'s colour', s.select && s.select.appearance === 'none'
      && /linear-gradient/.test(s.select.arrow), JSON.stringify(s.select));
    check('…as far from the frame as the text from the left', s.select && s.select.arrowAt.includes('calc(100% - ' + pad + 'px)'), s.select && s.select.arrowAt);
    }
    check('…as high as a text field', s.select && s.select.h === s.input.h, JSON.stringify(s));
    check('…not past its place', s.select && s.select.right <= s.select.wrap, JSON.stringify(s.select));
    check('total: brutto', s.cur.total === 'zł brutto', JSON.stringify(s.cur));
    check('tax: the currency alone', s.cur.tax === 'zł', JSON.stringify(s.cur));
    check('net rows: as they were', s.cur.subtotal === 'zł netto' && (!s.cur.shipping || s.cur.shipping === 'zł netto'), JSON.stringify(s.cur));
    // high contrast shows no background images: the browser's own arrow there
    if (!THREE) {
    await guest.emulateMedia({ forcedColors: 'active' });
    const forced = await guest.evaluate(() => getComputedStyle(document.querySelector('.ba-item-checkout-form .ba-checkout-form-field-wrapper select')).appearance);
    check('high contrast: the browser\'s own arrow', forced !== 'none', forced);
    await guest.emulateMedia({ forcedColors: 'none' });
    }
    // a shipping chosen (another one, or the only one again): Gridbox's script puts in the amounts only
    if (!(await guest.$('input[name="ba-checkout-shipping"]'))) {
      check('a shipping chosen (none on this copy)', false);
    } else {
    const written = await guest.evaluate(() => {
      const all = [...document.querySelectorAll('input[name="ba-checkout-shipping"]')];
      const pick = all.find((i) => !i.checked) || all[0];
      pick.checked = true;
      jQuery(pick).trigger('change');
      return pick.dataset.total;
    });
    await guest.waitForTimeout(500);
    s = await look();
    check('a shipping chosen: Gridbox\'s script wrote its total', !!written && s.total.trim() === written.trim(), `${written} / ${s.total}`);
    check('…the total still brutto, the tax still zł', s.cur.total === 'zł brutto' && s.cur.tax === 'zł', JSON.stringify(s.cur));
    }
    // the order form loaded again from the page (Gridbox 2's reloadCheckout, e.g. after a country; Gridbox 3's
    // CheckoutOrderForm.reload('.ba-order') — not reachable from outside its module — as it does it)
    await guest.evaluate((three) => (three ? app.fetch(location.href).then((text) => {
      const div = document.createElement('div');
      div.innerHTML = text;
      document.querySelector('.ba-order').innerHTML = div.querySelector('.ba-order').innerHTML;
    }) : app.checkoutForm.reloadCheckout()), THREE);
    await guest.waitForTimeout(800);
    s = await look();
    check('the order form loaded again: still brutto', s.cur.total === 'zł brutto' && s.cur.tax === 'zł', JSON.stringify(s.cur));
    if (process.env.MT_SHOT) {
      await guest.evaluate(() => document.querySelector('.ba-item-checkout-form select').scrollIntoView({ block: 'center' }));
      await guest.screenshot({ path: process.env.MT_SHOT });
    }
    // the setting off: as Gridbox
    sql(`UPDATE #__extensions SET params = JSON_SET(params, '$.shop_checkout_fix', '0') WHERE ${PLUGIN}`);
    await guest.goto(CHECKOUT_URL, { waitUntil: 'load', timeout: 90000 });
    s = await look();
    check('setting off: total as Gridbox writes it', s.cur.total === 'zł netto', JSON.stringify(s.cur));
    if (!THREE) check('setting off: drop-down field without space, the browser\'s arrow', s.select && s.select.pl === '0px' && s.select.appearance !== 'none', JSON.stringify(s.select));
  } finally {
    if (THREE) {
      sql(`UPDATE #__gridbox_store_currencies SET symbol = ${q(CURRENCY[1])} WHERE id = ${CURRENCY[0]}`);
      if (TAXES !== null) sql(`UPDATE #__gridbox_api SET \`key\` = ${q(TAXES)} WHERE service = 'taxes'`);
      if (fixture.tax) sql(`DELETE FROM #__gridbox_store_taxes WHERE id = ${fixture.tax}`);
      if (fixture.field) sql(`DELETE FROM #__gridbox_store_customer_info WHERE id = ${fixture.field}`);
    }
    sql(`UPDATE #__extensions SET params = CONVERT(UNHEX('${Buffer.from(params, 'utf8').toString('hex')}') USING utf8mb4) WHERE ${PLUGIN}`);
  }
});
