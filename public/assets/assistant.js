// OCM Assistant — floating chat widget (patient-facing).
(function () {
  'use strict';
  var cfg = window.OCM_CHAT;
  if (!cfg) return;
  var S = cfg.strings;
  var launcher = document.getElementById('chatLauncher');
  var panel = document.getElementById('chatPanel');
  var body = document.getElementById('chatBody');
  var chips = document.getElementById('chatChips');
  var form = document.getElementById('chatForm');
  var input = document.getElementById('chatInput');
  var closeBtn = document.getElementById('chatClose');
  if (!launcher || !panel || !body || !form || !input) return;

  var opened = false;
  var busy = false;

  function scrollDown() { body.scrollTop = body.scrollHeight; }

  function addMsg(kind, html, asText) {
    var div = document.createElement('div');
    div.className = 'chat-msg chat-' + kind;
    if (asText) { div.textContent = html; } else { div.innerHTML = html; }
    body.appendChild(div);
    scrollDown();
    return div;
  }

  function addCards(cards) {
    if (!cards || !cards.length) return;
    cards.forEach(function (c) {
      var el = document.createElement('div');
      el.className = 'chat-msg chat-bot chat-card';
      var inner = '<a class="chat-card-name" href="' + c.profile + '"></a>';
      if (c.dept) inner += '<span class="chat-card-dept"></span>';
      if (c.rating) inner += '<span class="chat-card-meta chat-card-rating"></span>';
      if (c.next) inner += '<span class="chat-card-meta chat-card-next"></span>';
      inner += '<span class="chat-card-actions"><a class="btn btn-primary btn-sm" href="' + c.book + '"></a></span>';
      el.innerHTML = inner;
      el.querySelector('.chat-card-name').textContent = c.name;
      var d = el.querySelector('.chat-card-dept'); if (d) d.textContent = c.dept;
      var r = el.querySelector('.chat-card-rating'); if (r) r.textContent = '★ ' + c.rating;
      var n = el.querySelector('.chat-card-next'); if (n) n.textContent = c.next;
      el.querySelector('.chat-card-actions a').textContent = c.book_label;
      body.appendChild(el);
    });
    scrollDown();
  }

  function setChips(list) {
    chips.innerHTML = '';
    (list || []).forEach(function (label) {
      var b = document.createElement('button');
      b.type = 'button';
      b.className = 'chat-chip';
      b.textContent = label;
      b.addEventListener('click', function () { send(label); });
      chips.appendChild(b);
    });
  }

  var typingEl = null;
  function showTyping() {
    typingEl = document.createElement('div');
    typingEl.className = 'chat-msg chat-bot chat-typing';
    typingEl.innerHTML = '<span></span><span></span><span></span>';
    body.appendChild(typingEl);
    scrollDown();
  }
  function hideTyping() { if (typingEl) { typingEl.remove(); typingEl = null; } }

  function send(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    busy = true;
    addMsg('user', text, true);
    setChips([]);
    showTyping();
    fetch(cfg.url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ message: text, _token: cfg.csrf })
    })
      .then(function (r) {
        if (r.status === 419) { location.reload(); throw new Error('session'); }
        return r.json();
      })
      .then(function (data) {
        hideTyping();
        busy = false;
        if (data && data.reply) {
          addMsg('bot', data.reply, false);
          addCards(data.cards);
          setChips(data.suggestions);
        } else {
          addMsg('bot', S.error, true);
        }
      })
      .catch(function () { hideTyping(); busy = false; addMsg('bot', S.error, true); });
  }

  function setOpen(o) {
    panel.hidden = !o;
    launcher.setAttribute('aria-expanded', o ? 'true' : 'false');
    launcher.classList.toggle('open', o);
    if (o && !opened) {
      opened = true;
      addMsg('bot', '<p></p>', false).querySelector('p').textContent = S.welcome;
      setChips(S.chips);
    }
    if (o) input.focus();
  }

  launcher.addEventListener('click', function () { setOpen(panel.hidden); });
  if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) setOpen(false); });
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var v = input.value;
    input.value = '';
    send(v);
  });
})();
