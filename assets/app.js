// OCM Clinic — front-end interactions
(function () {
  'use strict';
  function T(s) { return (window.OCM_T && window.OCM_T[s]) || s; }

  // ---- Theme toggle (dark / light) ----
  var root = document.documentElement;
  var toggle = document.getElementById('themeToggle');
  if (toggle) {
    toggle.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('ocm-theme', next); } catch (e) {}
    });
  }

  // ---- Mobile nav ----
  var burger = document.getElementById('navBurger');
  var links = document.getElementById('navLinks');
  if (burger && links) {
    var overlay = document.getElementById('navOverlay');
    var closeBtn = document.getElementById('navClose');
    var setOpen = function (o) {
      links.classList.toggle('open', o);
      if (overlay) overlay.classList.toggle('open', o);
      document.body.classList.toggle('nav-locked', o);
      burger.setAttribute('aria-expanded', o ? 'true' : 'false');
    };
    burger.addEventListener('click', function () { setOpen(!links.classList.contains('open')); });
    links.addEventListener('click', function (e) { if (e.target.closest('a')) setOpen(false); });
    if (overlay) overlay.addEventListener('click', function () { setOpen(false); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
  }

  // ---- Auto-hide flash messages ----
  setTimeout(function () {
    document.querySelectorAll('.flash').forEach(function (f) {
      f.style.transition = 'opacity .5s';
      f.style.opacity = '0';
      setTimeout(function () { f.remove(); }, 550);
    });
  }, 5000);

  // ---- Confirm modal for destructive forms ----
  var backdrop = null;
  function openModal(title, text, confirmLabel, onConfirm) {
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'modal-backdrop';
      backdrop.innerHTML = '<div class="modal"><h3></h3><p></p><div class="row-gap" style="margin-top:1rem;justify-content:flex-end">' +
        '<button type="button" class="btn btn-ghost modal-cancel">' + T('Keep it') + '</button>' +
        '<button type="button" class="btn btn-danger modal-ok"></button></div></div>';
      document.body.appendChild(backdrop);
      backdrop.addEventListener('click', function (e) { if (e.target === backdrop) close(); });
      backdrop.querySelector('.modal-cancel').addEventListener('click', close);
    }
    backdrop.querySelector('h3').textContent = title;
    backdrop.querySelector('p').textContent = text;
    var okBtn = backdrop.querySelector('.modal-ok');
    okBtn.textContent = confirmLabel;
    okBtn.onclick = function () { close(); onConfirm(); };
    backdrop.classList.add('open');
    function close() { backdrop.classList.remove('open'); }
  }
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      openModal(T('Are you sure?'), form.getAttribute('data-confirm'), form.getAttribute('data-confirm-label') || T('Yes, continue'), function () {
        form.dataset.confirmed = '1';
        form.submit();
      });
    });
  });

  // ---- Slot picker (booking + reschedule) ----
  var picker = document.querySelector('[data-slot-picker]');
  if (picker) {
    var doctorId = picker.getAttribute('data-doctor');
    var dateInput = picker.querySelector('input[type="date"]');
    var grid = picker.querySelector('.slot-grid');
    var pills = picker.querySelectorAll('.date-pill');
    var slotField = document.getElementById('slot_id');
    var submitBtn = document.getElementById('bookSubmit');
    var status = picker.querySelector('.slots-status');

    function markActive(dateStr) {
      pills.forEach(function (p) { p.classList.toggle('active', p.getAttribute('data-date') === dateStr); });
      if (dateInput) dateInput.value = dateStr;
    }
    function load(dateStr) {
      markActive(dateStr);
      grid.innerHTML = '';
      if (status) status.textContent = T('Loading available times…');
      fetch(picker.getAttribute('data-api') + '?doctor_id=' + encodeURIComponent(doctorId) + '&date=' + encodeURIComponent(dateStr))
        .then(function (r) { return r.json(); })
        .then(function (data) {
          if (status) status.textContent = '';
          grid.innerHTML = '';
          if (!data.slots || !data.slots.length) {
            grid.innerHTML = '<div class="slots-empty" style="grid-column:1/-1">' + T('No free times on this day. Try another date.') + '</div>';
            return;
          }
          data.slots.forEach(function (s) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'slot';
            b.textContent = s.start_time;
            b.addEventListener('click', function () {
              grid.querySelectorAll('.slot').forEach(function (x) { x.classList.remove('selected'); });
              b.classList.add('selected');
              if (slotField) slotField.value = s.id;
              if (submitBtn) submitBtn.disabled = false;
            });
            grid.appendChild(b);
          });
        })
        .catch(function () { if (status) status.textContent = T('Could not load times. Check your connection and try again.'); });
    }
    pills.forEach(function (p) {
      p.addEventListener('click', function () { load(p.getAttribute('data-date')); });
    });
    if (dateInput) {
      dateInput.addEventListener('change', function () { if (dateInput.value) load(dateInput.value); });
    }
    if (picker.getAttribute('data-initial')) load(picker.getAttribute('data-initial'));
  }

  // ---- Register page: role tabs show/hide doctor fields ----
  var roleTabs = document.querySelectorAll('.role-tab');
  if (roleTabs.length) {
    var roleInput = document.getElementById('roleInput');
    var doctorFields = document.getElementById('doctorFields');
    roleTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        roleTabs.forEach(function (t) { t.classList.remove('active'); });
        tab.classList.add('active');
        var role = tab.getAttribute('data-role');
        if (roleInput) roleInput.value = role;
        if (doctorFields) doctorFields.style.display = role === 'doctor' ? '' : 'none';
      });
    });
  }

  // ---- Admin enquiry reply toggles ----
  document.querySelectorAll('[data-reply-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var box = document.getElementById(btn.getAttribute('data-reply-toggle'));
      if (box) box.style.display = box.style.display === 'none' ? '' : 'none';
    });
  });
})();
