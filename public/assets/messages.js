// OCM Clinic - messaging UI and live badges
(function () {
  'use strict';
  function fmt(iso, lang) {
    var d = new Date(iso.replace(' ', 'T'));
    if (isNaN(d)) return '';
    var today = new Date(), same = d.toDateString() === today.toDateString();
    var loc = lang === 'ar' ? 'ar' : 'en-GB';
    var opt = same ? { hour: '2-digit', minute: '2-digit' } : { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' };
    try { return d.toLocaleString(loc, opt); } catch (e) { return d.toString(); }
  }
  function el(tag, cls, text) { var e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; }

  // ---- Live badges (bell + Messages link), refreshed every 20 s ----
  function setBadge(node, n, hostCls) {
    if (!node) return;
    node.textContent = n > 9 ? '9+' : String(n);
    node.hidden = !(n > 0);
  }
  function refreshBadges() {
    var base = window.OCM_BASE || '';
    fetch(base + '/api/unread', { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
      var bell = document.getElementById('bellBadge'), mb = document.getElementById('msgBadge');
      setBadge(bell, d.notifications | 0); setBadge(mb, d.messages | 0);
      document.querySelectorAll('.js-msg-badge').forEach(function (n) { setBadge(n, d.messages | 0); });
    }).catch(function () {});
  }
  if (document.getElementById('bellBadge')) setInterval(function () { if (!document.hidden) refreshBadges(); }, 20000);

  // ---- Inbox ----
  var M = window.OCM_MSG;
  if (M) {
    var box = document.getElementById('msgConvos');
    var render = function (convos) {
      box.textContent = '';
      if (!convos.length) { box.appendChild(el('div', 'card empty-state', null)).appendChild(el('p', 'muted', M.t.empty)); return; }
      convos.forEach(function (c) {
        var a = el('a', 'msg-convo' + (c.unread ? ' unread' : ''));
        a.href = M.base + c.id;
        var av = el('span', 'avatar', (c.name.replace(/^Dr\.\s*/, '').trim()[0] || '?').toUpperCase());
        var body = el('span', 'msg-convo-body');
        var top = el('span', 'msg-convo-top');
        top.appendChild(el('b', null, c.name));
        top.appendChild(el('small', 'muted', fmt(c.at, M.lang)));
        body.appendChild(top);
        body.appendChild(el('span', 'msg-convo-last', (c.mine ? M.t.you : '') + c.last));
        a.appendChild(av); a.appendChild(body);
        if (c.unread) a.appendChild(el('span', 'bell-badge msg-unread', String(c.unread)));
        box.appendChild(a);
      });
    };
    render(M.convos);
    setInterval(function () {
      if (document.hidden) return;
      fetch(M.api, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) { if (d.convos) render(d.convos); }).catch(function () {});
    }, 8000);
  }

  // ---- Thread ----
  var T = window.OCM_THREAD;
  if (T) {
    var list = document.getElementById('msgList'), form = document.getElementById('msgForm'), ta = document.getElementById('msgBody'), btn = document.getElementById('msgSend');
    var last = 0, empty = null;
    var add = function (m) {
      if (m.id <= last) return;
      last = m.id;
      if (empty) { empty.remove(); empty = null; }
      var row = el('div', 'msg ' + (m.mine ? 'msg-mine' : 'msg-theirs'));
      row.appendChild(el('div', 'msg-text', m.body));
      row.appendChild(el('small', 'msg-time', fmt(m.at, T.lang)));
      list.appendChild(row);
    };
    var toEnd = function () { list.scrollTop = list.scrollHeight; };
    if (!T.messages.length) { empty = el('p', 'muted msg-empty', T.t.empty); list.appendChild(empty); }
    T.messages.forEach(add); toEnd();
    var grow = function () { ta.style.height = 'auto'; ta.style.height = Math.min(ta.scrollHeight, 140) + 'px'; };
    ta.addEventListener('input', grow);
    ta.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); form.requestSubmit(); } });
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var text = ta.value.trim(); if (!text) return;
      btn.disabled = true;
      var fd = new URLSearchParams(); fd.set('body', text); fd.set('_token', T.csrf);
      fetch(T.api, { method: 'POST', credentials: 'same-origin', body: fd }).then(function (r) { return r.json(); }).then(function (d) {
        if (d.message) { add(d.message); ta.value = ''; grow(); toEnd(); } else { alert(T.t.fail); }
      }).catch(function () { alert(T.t.fail); }).then(function () { btn.disabled = false; ta.focus(); });
    });
    setInterval(function () {
      if (document.hidden) return;
      fetch(T.api + '?after=' + last, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.messages || !d.messages.length) return;
        var atEnd = list.scrollHeight - list.scrollTop - list.clientHeight < 80;
        d.messages.forEach(add); if (atEnd) toEnd(); refreshBadges();
      }).catch(function () {});
    }, 4000);
    refreshBadges();
  }
})();
