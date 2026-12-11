/**
 * MerTools — Gridbox 2's icon packs in Gridbox 3's window of icons (Feature/IconPacks): tabs over its own grid
 * ("My icons", with its upload and delete), one per pack (Font Awesome Solid, Regular, Brands, Flaticon, Material),
 * each loaded as SVG at its first opening. The search field filters the tab that is open. A picked icon is written
 * into Gridbox's library (its row made once) and handed to the editor as Gridbox's own window does, so it lands
 * wherever an icon was being chosen.
 */
(() => {
  'use strict';
  const node = document.getElementById('mertools-icons-config');
  if (!node) return;
  let cfg;
  try { cfg = JSON.parse(node.textContent); } catch (e) { return; }
  const lib = document.querySelector('.ba-icon-library');
  const own = lib && lib.querySelector(':scope > .ba-modal-content');
  if (!own || !window.top.app) return;

  const style = document.createElement('style');
  style.textContent = '.mt-icon-tabs{display:flex;flex-wrap:wrap;gap:6px;padding:0 16px 8px}'
    + '.mt-icon-tabs button{font:inherit;font-size:13px;padding:6px 12px;border-radius:6px;border:1px solid rgba(128,128,128,.35);background:transparent;color:inherit;cursor:pointer}'
    + '.mt-icon-tabs button[aria-selected="true"]{background:var(--primary,#2f80ed);border-color:var(--primary,#2f80ed);color:#fff}'
    + '.mt-icon-pane .mt-icon svg{width:24px;height:24px}.mt-icon-pane .mt-icon{cursor:pointer}.mt-icon-pane .mt-icon.mt-busy{opacity:.4}'
    + '.mt-icon-pane .mt-icon-note{grid-column:1/-1;opacity:.7}';
  document.head.append(style);

  const tabs = document.createElement('div');
  tabs.className = 'mt-icon-tabs';
  tabs.setAttribute('role', 'tablist');
  const pane = document.createElement('div');
  pane.className = 'ba-modal-content ba-spacing-p-md mt-icon-pane';
  pane.hidden = true;
  const grid = document.createElement('div');
  grid.className = 'ba-grid-sm ba-grid-cols-11';
  pane.append(grid);
  own.before(tabs);
  own.after(pane);
  // upload and delete work on Gridbox's own icons only
  const tools = lib.querySelector('.add-custom-icons') ? lib.querySelector('.add-custom-icons').parentElement : null;
  const search = lib.querySelector('input.filter-search');
  const packs = {};
  let open = '';

  const filter = () => {
    const q = search ? search.value.toLowerCase().trim() : '';
    // Gridbox's own class: [hidden] loses to the card's .ba-flex-center {display:flex}
    grid.querySelectorAll('.mt-icon').forEach((card) => card.classList.toggle('ba-hide-element', q !== '' && !card.title.includes(q)));
  };

  const note = (text) => { grid.innerHTML = ''; const p = document.createElement('p'); p.className = 'mt-icon-note'; p.textContent = text; grid.append(p); };

  const show = async (key) => {
    open = key;
    tabs.querySelectorAll('button').forEach((b) => b.setAttribute('aria-selected', String(b.dataset.key === key)));
    own.hidden = key !== '';
    pane.hidden = key === '';
    if (tools) tools.style.visibility = key === '' ? '' : 'hidden';
    if (key === '') return;
    if (!packs[key]) {
      note('…');
      try {
        const r = await fetch(cfg.url + '?mertools_icons=pack&pack=' + encodeURIComponent(key) + '&' + cfg.token + '=1&v=' + encodeURIComponent(cfg.version), { credentials: 'same-origin' });
        const data = await r.json();
        if (!data.ok) throw new Error();
        packs[key] = data.icons;
      } catch (e) {
        note(cfg.texts.error);
        return;
      }
    }
    if (open !== key) return;
    // the SVG comes from MerTools' own fonts (Tool/IconFont), the names are [a-z0-9-]
    grid.innerHTML = packs[key].map(([name, cls, svg]) => '<div class="ba-card ba-card-hover ba-spacing-p-md ba-flex-center mt-icon" data-name="'
      + name + '" title="' + cls + '">' + svg + '</div>').join('');
    filter();
  };

  cfg.tabs.forEach((tab) => {
    const b = document.createElement('button');
    b.type = 'button';
    b.dataset.key = tab.key;
    b.setAttribute('role', 'tab');
    b.textContent = tab.title;
    b.addEventListener('click', () => show(tab.key));
    tabs.append(b);
  });
  show('');
  if (search) search.addEventListener('input', filter);

  grid.addEventListener('click', async (event) => {
    const card = event.target.closest('.mt-icon');
    if (!card) return;
    // not Gridbox's handler of its own cards (it would hand over an icon that is not in its library yet)
    event.stopPropagation();
    if (document.body.classList.contains('disable-icon-selection') || card.classList.contains('mt-busy')) return;
    card.classList.add('mt-busy');
    try {
      const body = new FormData();
      body.append('name', card.dataset.name);
      body.append(cfg.token, '1');
      const r = await fetch(cfg.url + '?mertools_icons=use', { method: 'POST', body, credentials: 'same-origin' });
      const data = await r.json();
      if (!data.ok) throw new Error(data.message || '');
      window.top.app.messageData = { id: String(data.id), title: data.title, icon: data.icon };
      window.top.app.checkModule('messageListener');
    } catch (e) {
      if (window.top.app.showNotice) window.top.app.showNotice(cfg.texts.error, 'ba-alert'); else window.alert(cfg.texts.error);
    } finally {
      card.classList.remove('mt-busy');
    }
  });
})();
