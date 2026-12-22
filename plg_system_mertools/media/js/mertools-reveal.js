/**
 * MerTools — customers' data in the clear for whoever knows the vault's password (Feature\Vault): in
 * Gridbox's list of orders and Balbooa Forms' list of submissions a button Show data (for the rows
 * ticked) and Export data (the rows ticked, or all: an encrypted ZIP with a password of its own, shown
 * once). The password is asked in a window each time and forgotten when the window closes; everything
 * shown is written as text, never as HTML.
 */
(() => {
  'use strict';
  const node = document.getElementById('mertools-reveal-config');
  const form = document.getElementById('adminForm');
  const toolbar = document.getElementById('toolbar');
  if (!node || !form || !toolbar) return;
  const cfg = JSON.parse(node.textContent);
  const T = cfg.texts;
  const ticked = () => [...form.querySelectorAll('input[name="cid[]"]:checked')].map((c) => c.value).filter((v) => /^\d+$/.test(v));
  const el = (tag, text, css) => {
    const e = document.createElement(tag);
    if (text !== undefined) e.textContent = text;
    if (css) e.style.cssText = css;
    return e;
  };
  const save = (blob, name) => {
    const a = el('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    a.click();
    setTimeout(() => URL.revokeObjectURL(a.href), 60000);
  };
  const post = async (action, data) => {
    const fd = new FormData();
    fd.append('mertools_action', action);
    fd.append('type', cfg.type);
    fd.append(cfg.token, '1');
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch(cfg.url, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    if (action === 'vault_file' && res.ok && !(res.headers.get('Content-Type') || '').includes('json')) return res.blob();
    const json = await res.json();
    if (!json.success) throw new Error(json.message || T.ERROR);
    return json;
  };

  const open = (title, hint, action, ids) => {
    const dlg = el('dialog', undefined, 'width:min(46rem,94vw);max-height:88vh;overflow:auto;padding:1.25rem;border:1px solid #8888;border-radius:.5rem;background:Canvas;color:CanvasText;font-size:1rem;line-height:1.45');
    dlg.id = 'mt-reveal';
    dlg.style.colorScheme = document.documentElement.dataset.bsTheme === 'dark' ? 'dark' : 'light';
    const head = el('h3', title, 'margin:0 0 .5rem;color:inherit');
    head.id = 'mt-reveal-title';
    dlg.setAttribute('aria-labelledby', head.id);
    const ask = el('form');
    const label = el('label', T.PASSWORD, 'display:block;margin:.5rem 0 .25rem');
    const input = el('input', undefined, 'width:100%;box-sizing:border-box;padding:.5rem;height:auto;color:inherit;background:Field;border:1px solid #8888;border-radius:.25rem');
    input.type = 'password';
    input.autocomplete = 'off';
    label.htmlFor = input.id = 'mt-reveal-password';
    const status = el('p', '', 'margin:.75rem 0;min-height:1.4em');
    status.setAttribute('role', 'status');
    const go = el('button', T.OPEN);
    go.className = 'btn btn-primary';
    const close = el('button', T.CLOSE, 'margin-inline-start:.5rem');
    close.type = 'button';
    close.className = 'btn btn-secondary';
    close.addEventListener('click', () => dlg.close());
    const out = el('div');
    const row = el('div');
    row.append(go, close);
    ask.append(el('p', hint, 'margin:0'), label, input, status, row);
    dlg.append(head, ask, out);
    dlg.addEventListener('close', () => { input.value = ''; dlg.remove(); });
    ask.addEventListener('submit', async (e) => {
      e.preventDefault();
      go.disabled = true;
      status.textContent = T.WORKING;
      const password = input.value.normalize('NFC');
      try {
        const answer = await post(action, { ids: ids.join(','), password });
        if (!dlg.open) return;
        status.textContent = '';
        ask.replaceChildren();
        out.replaceChildren(...(action === 'vault_export' ? zip(answer) : list(answer.items, password)), close);
        close.focus();
      } catch (err) {
        status.textContent = err.message || T.ERROR;
        go.disabled = false;
        input.select();
      }
    });
    document.body.append(dlg);
    dlg.showModal();
    input.focus();
  };

  const zip = (answer) => {
    save(new Blob([Uint8Array.from(atob(answer.data), (c) => c.charCodeAt(0))], { type: 'application/zip' }), answer.name);
    const pass = el('code', answer.password, 'display:block;font-size:1.2rem;padding:.5rem;margin:.5rem 0;user-select:all');
    pass.className = 'mt-reveal-zip';
    return [el('p', T.ZIP.replace('%s', answer.count)), pass, el('p', T.ZIP_HINT)];
  };

  const list = (items, password) => (items.length ? items : [null]).map((item) => {
    if (!item) return el('p', T.NOTHING);
    const box = el('section', undefined, 'margin:0 0 1.25rem');
    box.className = 'mt-reveal-item';
    box.append(el('h4', [item.title, item.date, item.total && item.total + ' ' + item.currency].filter(Boolean).join(' · '), 'margin:.5rem 0;color:inherit'));
    const table = el('table', undefined, 'width:100%;border-collapse:collapse');
    item.fields.forEach(([title, value]) => {
      const tr = el('tr');
      const th = el('th', title, 'text-align:start;font-weight:normal;opacity:.75;padding:.25rem .75rem .25rem 0;vertical-align:top;width:35%');
      th.scope = 'row';
      tr.append(th, el('td', value, 'padding:.25rem 0;white-space:pre-wrap;overflow-wrap:anywhere'));
      table.append(tr);
    });
    box.append(item.fields.length ? table : el('p', T.NOTHING));
    if ((item.files || []).length) {
      box.append(el('p', T.FILES, 'margin:.5rem 0 .25rem'));
      item.files.forEach(([name, path]) => {
        const b = el('button', T.DOWNLOAD.replace('%s', name), 'display:block;margin:.25rem 0');
        b.type = 'button';
        b.className = 'btn btn-secondary btn-sm';
        b.addEventListener('click', async () => {
          b.disabled = true;
          try { save(await post('vault_file', { path, password }), name); } catch (err) { window.alert(err.message || T.ERROR); }
          b.disabled = false;
        });
        box.append(b);
      });
    }
    return box;
  });

  const tool = (id, icon, text, click) => {
    const wrap = el('div');
    wrap.id = id;
    const b = el('button');
    b.type = 'button';
    b.className = 'btn btn-primary';
    const i = el('span');
    i.className = icon;
    i.setAttribute('aria-hidden', 'true');
    b.append(i, ' ' + text);
    b.addEventListener('click', click);
    wrap.append(b);
    toolbar.append(wrap);
  };
  tool('toolbar-mt-reveal', 'icon-unlock', T.SHOW, () => {
    const ids = ticked();
    if (ids.length) open(T.SHOW, '', 'vault_show', ids);
    else window.alert(T.TICK);
  });
  tool('toolbar-mt-reveal-export', 'icon-download', T.EXPORT, () => {
    const ids = ticked();
    open(T.EXPORT, ids.length ? T.EXPORT_SOME.replace('%s', ids.length) : T.EXPORT_ALL, 'vault_export', ids);
  });
})();
