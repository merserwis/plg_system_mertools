/**
 * MerTools for Gridbox — the panel of the encryption of customers' data (MtvaultField): the first
 * password and the recovery key, what is encrypted, Encrypt now, a new password, everything put back.
 * The passwords go only with the request that needs them. The panel is inside Joomla's form of the page,
 * so its inputs have no name and Enter in them does not send that form.
 */
(function () {
  'use strict';

  function init(box) {
    var cfg = JSON.parse(box.getAttribute('data-mt-vault'));
    var T = cfg.texts;
    var lang = document.documentElement.lang || undefined;
    var ids = 0;

    function el(tag, cls, text) {
      var e = document.createElement(tag);
      if (cls) { e.className = cls; }
      if (text !== undefined) { e.textContent = text; }
      return e;
    }
    function fill(text, values) {
      return text.replace('%s', values[0]);
    }
    function num(n) { return Number(n || 0).toLocaleString(lang); }

    var body = el('div');
    var note = el('div', 'mt-3');
    note.setAttribute('role', 'status');
    note.setAttribute('aria-live', 'polite');
    box.append(body, note);

    function say(kind, text) {
      note.replaceChildren();
      if (text) { note.append(el('div', 'alert alert-' + kind + ' mb-0', text)); }
    }
    function call(action, data) {
      var fd = new FormData();
      fd.append(cfg.token, '1');
      Object.keys(data || {}).forEach(function (k) { fd.append(k, data[k]); });
      return fetch('index.php?option=com_plugins&mertools_action=' + action, {
        method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' }
      }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d || !d.success) { throw new Error((d && d.message) || T.ERROR); }
        return d;
      });
    }
    /** a request with the panel's buttons off meanwhile */
    function work(promise) {
      var controls = box.querySelectorAll('button, input');
      controls.forEach(function (c) { c.disabled = true; });
      say('info', T.WORKING);
      return promise.catch(function (e) {
        controls.forEach(function (c) { c.disabled = false; });
        say('danger', e.message || T.ERROR);
      });
    }
    function secret(label, submit) {
      var id = 'mt-vault-' + (++ids);
      var row = el('div', 'mb-2');
      var l = el('label', 'form-label', label);
      var i = el('input', 'form-control');
      l.htmlFor = i.id = id;
      i.type = 'password';
      i.autocomplete = 'new-password';
      i.style.maxWidth = '28rem';
      i.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); submit(); }
      });
      row.append(l, i);
      return { row: row, get: function () { return i.value.normalize('NFC'); }, input: i };
    }
    function button(cls, text, click) {
      var b = el('button', 'btn ' + cls, text);
      b.type = 'button';
      b.addEventListener('click', click);
      return b;
    }
    /** two inputs of a new password; get() is null, with a message, while they differ */
    function twice(submit) {
      var a = secret(fill(T.NEW, [cfg.min]), submit);
      var b = secret(T.REPEAT, submit);
      var hint = el('p', 'small', T.HINT + ' ');
      var link = el('a', '', T.HINT_LINK);
      link.href = 'https://www.explainxkcd.com/wiki/index.php/936:_Password_Strength';
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      hint.append(link);
      return { rows: [a.row, b.row, hint], get: function () {
        if (a.get() !== b.get()) { say('danger', T.DIFFERENT); b.input.focus(); return null; }
        return a.get();
      } };
    }

    function setup() {
      var go = function () {
        var p = fields.get();
        if (p === null) { return; }
        work(call('vault_setup', { 'new': p }).then(function (d) { say(); recovery(d.recovery, d.id); }));
      };
      var fields = twice(go);
      body.replaceChildren(el('p', '', T.SETUP_INTRO), el('div', 'alert alert-warning', T.EFFECTS));
      fields.rows.forEach(function (r) { body.append(r); });
      body.append(button('btn-primary', T.CREATE, go));
    }

    function recovery(key, id) {
      var code = el('pre', 'border rounded p-3 user-select-all', key.replace(/((?:[0-9a-f]{4}-){7}[0-9a-f]{4})-/, '$1\n'));
      code.style.whiteSpace = 'pre-wrap';
      var line = el('div', 'form-check mb-3');
      var c = el('input', 'form-check-input');
      var l = el('label', 'form-check-label', T.SAVED);
      c.type = 'checkbox';
      l.htmlFor = c.id = 'mt-vault-saved';
      line.append(c, l);
      var start = button('btn-primary', T.START, function () {
        if (!window.confirm(T.START_ASK)) { return; }
        work(call('vault_confirm', { id: id }).then(function (d) { say(); show(d); }));
      });
      start.disabled = true;
      c.addEventListener('change', function () { start.disabled = !c.checked; });
      body.replaceChildren(el('h4', '', T.RECOVERY), el('p', '', T.RECOVERY_DESC), code, line, start);
      code.tabIndex = 0;
      code.focus();
    }

    function details(title, parts) {
      var d = el('details', 'mt-3');
      d.append(el('summary', '', title));
      var inner = el('div', 'mt-2');
      parts.forEach(function (p) { inner.append(p); });
      d.append(inner);
      return d;
    }

    /** asked again until the server says it is done; many rounds that seal nothing are left to the visits of the site */
    function run(idle) {
      return call('vault_run').then(function (d) {
        var r = d.result;
        var still = r.orders + r.forms + r.files > 0 ? 0 : (idle || 0) + 1;
        if (!r.done && still < 10) {
          var sealed = d.stats.orders + d.stats.forms;
          say('info', T.WORKING + ' ' + num(sealed) + ' / ' + num(sealed + d.stats.ordersPlain + d.stats.formsPlain));
          return run(still);
        }
        return d;
      });
    }
    function off(password) {
      return call('vault_off', { password: password }).then(function (d) {
        return d.result.done ? d : off(password);
      });
    }

    function show(d) {
      if (d.state === 'none') { setup(); return; }
      var s = d.stats;
      var on = d.state === 'on';
      var list = el('dl', 'row mb-2');
      var row = function (k, v) { list.append(el('dt', 'col-sm-5 fw-normal', k), el('dd', 'col-sm-7 mb-1', v)); };
      row(T.ORDERS, num(s.orders) + (s.ordersPlain ? ' (' + fill(T.WAITING, [num(s.ordersPlain)]) + ')' : ''));
      row(T.FORMS, num(s.forms) + (s.formsPlain ? ' (' + fill(T.WAITING, [num(s.formsPlain)]) + ')' : ''));
      row(fill(T.STATUSES, [num(s.days)]), s.statuses.join(', '));
      row(T.LAST, s.last ? new Date(s.last.at * 1000).toLocaleString(lang) + (s.last.errors ? ' — ' + fill(T.LAST_ERRORS, [num(s.last.errors)]) : '') : T.LAST_NONE);

      var changeGo = function () {
        var p = next.get();
        if (p === null) { return; }
        work(call('vault_password', { password: current.get(), 'new': p }).then(function (r) { show(r); say('success', T.CHANGED); }));
      };
      var current = secret(T.CURRENT, changeGo);
      var next = twice(changeGo);
      var offGo = function () {
        if (!window.confirm(T.OFF_ASK)) { return; }
        work(off(offPass.get()).then(function (r) {
          show(r);
          say(r.result.errors ? 'warning' : 'success', r.result.errors ? fill(T.OFF_ERRORS, [num(r.result.errors)]) : T.OFF_DONE);
        }, function (e) {
          // a part may be done already: the panel shows what is true now
          return call('vault_status').then(show).then(function () { throw e; }, function () { throw e; });
        }));
      };
      var offPass = secret(T.CURRENT, offGo);

      body.replaceChildren(el('div', 'alert alert-' + (on ? 'success' : 'warning'), on ? T.ON : T.OFF_HALF), list);
      if (on) {
        body.append(button('btn-primary', T.RUN, function () {
          if (!window.confirm(T.RUN_ASK)) { return; }
          work(run().then(function (r) {
            show(r);
            var text = r.result.errors ? fill(T.LAST_ERRORS, [num(r.result.errors)]) : (r.result.done ? T.RUN_DONE : T.RUN_MORE);
            say(r.result.errors || !r.result.done ? 'warning' : 'success', text);
          }));
        }), el('p', 'mt-2 small', T.BACKUPS), details(T.CHANGE, [current.row].concat(next.rows, button('btn-secondary', T.CHANGE, changeGo))));
      } else {
        body.append(button('btn-primary', T.BACK_ON, function () {
          work(call('vault_confirm').then(function (r) { say(); show(r); }));
        }));
      }
      body.append(details(T.OFF, [el('p', '', T.OFF_DESC), offPass.row, button('btn-danger', T.OFF, offGo)]));
    }

    body.textContent = T.LOADING;
    call('vault_status').then(show).catch(function (e) { body.textContent = ''; say('danger', e.message || T.ERROR); });
  }

  function start() {
    document.querySelectorAll('[data-mt-vault]').forEach(init);
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', start);
  } else {
    start();
  }
})();
