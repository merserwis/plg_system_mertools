/**
 * MerTools — the Link Picker of the Gridbox editor opens with the folders open the last time. Gridbox
 * makes its tree (apps, categories, pages, menus) anew at every opening, all closed; the folders the
 * user opened (by the path of their names) and the place of the list are kept in this browser, for each
 * user, and given back to the new tree. Gridbox's own clicks (open, close, choose a link) are untouched.
 */
(() => {
  'use strict';
  const node = document.getElementById('mertools-linktree-config');
  // Gridbox 2: .availible-folders, its list scrolls, an open folder .visible-branch, names in a span;
  // Gridbox 3: .ba-folder-tree, the window's body scrolls, .visible-subfolders, names in .ba-folders-item-title
  const box = document.querySelector('#link-select-modal .availible-folders, #link-select-modal .ba-folder-tree');
  if (!node || !box) return;
  const g3 = box.classList.contains('ba-folder-tree');
  const OPEN = g3 ? 'visible-subfolders' : 'visible-branch';
  let cfg;
  try { cfg = JSON.parse(node.textContent); } catch (e) { return; }
  const KEY = 'mertools-link-tree:' + (cfg.user || 0);
  const MAX = 300;
  const read = () => {
    try {
      const v = JSON.parse(localStorage.getItem(KEY) || 'null');
      return v && Array.isArray(v.open) ? { open: v.open.map(String), top: Number(v.top) || 0 } : { open: [], top: 0 };
    } catch (e) {
      return { open: [], top: 0 };
    }
  };
  const write = (v) => {
    try { localStorage.setItem(KEY, JSON.stringify(v)); } catch (e) { /* storage full or off: not kept */ }
  };
  const name = (li) => {
    const span = li.querySelector(':scope > span, :scope > .ba-folders-item-title');
    return span ? span.textContent.trim() : '';
  };
  /** a folder by the names from the top of the tree down to it */
  const path = (li) => {
    const names = [];
    for (let el = li; el && el !== box; el = el.parentElement) {
      if (el.tagName === 'LI') names.unshift(name(el));
    }
    return names.join('\n');
  };
  const list = () => box.querySelector(':scope > ul');
  const scroller = () => (g3 ? box.closest('.modal-body') : list());
  let state = read();
  let restoring = false;

  const save = () => {
    const open = [...box.querySelectorAll('li.' + OPEN)].map(path).slice(0, MAX);
    const el = scroller();
    state = { open, top: el ? el.scrollTop : state.top };
    write(state);
  };

  const restore = () => {
    const el = list() && scroller();
    if (!el) return;
    restoring = true;
    const open = new Set(state.open);
    if (open.size) {
      box.querySelectorAll('li').forEach((li) => {
        if (li.querySelector(':scope > ul') && open.has(path(li))) li.classList.add(OPEN);
      });
    }
    // the window is shown right after the tree is put in: the place of the list once it has its height
    const top = state.top;
    const scroll = () => { if (top) el.scrollTop = top; };
    scroll();
    requestAnimationFrame(() => {
      scroll();
      setTimeout(() => { scroll(); restoring = false; }, 350);
    });
  };

  // a new tree from Gridbox (selectLink.js: the whole list put in at every opening)
  new MutationObserver((records) => {
    if (records.some((r) => [...r.addedNodes].some((n) => n.nodeType === 1 && n.tagName === 'UL'))) restore();
  }).observe(box, { childList: true });
  if (list()) restore();

  // Gridbox opens and closes a folder in its own handler: what it did is read right after it
  box.addEventListener('click', (e) => {
    if (e.target.closest && e.target.closest('i.zmdi-chevron-right')) setTimeout(save, 0);
  });
  let timer = 0;
  (box.closest('.modal-body') || box).addEventListener('scroll', () => {
    if (restoring) return;
    clearTimeout(timer);
    timer = setTimeout(save, 200);
  }, true);
})();
