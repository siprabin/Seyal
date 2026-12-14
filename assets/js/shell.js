/* App shell: light/dark theme switch and the Ctrl/⌘ K "search or jump to" palette. */

/* Theme picker: Glass (default), Midnight, Studio or Bold, each in Light or Dark. Both choices are kept in
   cookies so the server draws the next page in the right theme, with no flash. */
(function () {
  'use strict';
  var root = document.documentElement;
  var keep = function (name, value) {
    document.cookie = name + '=' + value + '; path=/; max-age=31536000; SameSite=Lax';
  };
  var mark = function (attr, value) {
    document.querySelectorAll('[' + attr + ']').forEach(function (b) {
      var on = b.getAttribute(attr) === value;
      b.classList.toggle('active', on);
      b.setAttribute('aria-pressed', on ? 'true' : 'false');
    });
  };
  var changed = function () {
    document.dispatchEvent(new CustomEvent('seyal:theme', { detail: { theme: root.dataset.theme, mode: root.getAttribute('data-bs-theme') } }));
  };

  window.seyalSetTheme = function (theme) {
    if (['midnight', 'studio', 'bold', 'glass'].indexOf(theme) < 0) return;
    root.setAttribute('data-theme', theme);
    keep('seyal_theme', theme);
    mark('data-set-theme', theme);
    changed();
  };
  window.seyalSetMode = function (mode) {
    if (mode !== 'light' && mode !== 'dark') return;
    root.setAttribute('data-bs-theme', mode);
    keep('seyal_mode', mode);
    mark('data-set-mode', mode);
    changed();
  };
  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-set-theme]');
    if (t) return window.seyalSetTheme(t.getAttribute('data-set-theme'));
    var m = e.target.closest('[data-set-mode]');
    if (m) { e.stopPropagation(); window.seyalSetMode(m.getAttribute('data-set-mode')); }
  });
})();

/* Command palette: every menu page plus quick searches, filtered as you type. */
(function () {
  'use strict';
  var el = document.getElementById('cmdk');
  if (!el || !window.bootstrap) return;
  var modal = new bootstrap.Modal(el);
  var input = el.querySelector('input');
  var list = el.querySelector('.cmdk-list');
  var empty = el.querySelector('.cmdk-empty');
  var d = el.dataset;
  var items = [], shown = [], on = 0;

  // Pages come from the sidebar, so the palette always matches what this person can open.
  document.querySelectorAll('.sidebar-nav .nav-link').forEach(function (a) {
    var label = a.querySelector('span:not(.badge)');
    var icon = a.querySelector('i');
    if (!label) return;
    var heading = '', prev = a.previousElementSibling;
    while (prev && !prev.classList.contains('nav-heading')) prev = prev.previousElementSibling;
    if (prev) heading = prev.textContent.trim();
    var text = label.textContent.trim();
    items.push({ label: text, icon: icon ? icon.className : 'bi bi-arrow-right', href: a.getAttribute('href'), hint: heading === text ? '' : heading });
  });
  document.querySelectorAll('.topbar .dropdown-menu a.dropdown-item[href]').forEach(function (a) {
    if (a.target === '_blank' || a.closest('.lang-menu')) return;
    var icon = a.querySelector('i');
    items.push({ label: a.textContent.trim(), icon: icon ? icon.className.replace(/\bme-\d\b/, '') : 'bi bi-arrow-right', href: a.getAttribute('href'), hint: '' });
  });

  function norm(s) { return (s || '').toLocaleLowerCase(); }
  function score(label, q) {
    var l = norm(label);
    if (!q) return 1;
    if (l.indexOf(q) === 0) return 3;
    if (l.indexOf(' ' + q) > -1) return 2;
    if (l.indexOf(q) > -1) return 1.5;
    var i = 0; // letters in order, e.g. "mytk" finds "My Tasks"
    for (var c = 0; c < l.length && i < q.length; c++) if (l[c] === q[i]) i++;
    return i === q.length ? 1 : 0;
  }
  function searches(q) {
    var out = [];
    var raw = input.value.trim();
    if (!raw) return out;
    var enc = encodeURIComponent(raw);
    if (d.qProjects) out.push({ label: d.tProjects.replace(':q', raw), icon: 'bi bi-kanban', href: d.qProjects.replace('__Q__', enc), hint: d.tSearch });
    if (d.qTasks) out.push({ label: d.tTasks.replace(':q', raw), icon: 'bi bi-check2-square', href: d.qTasks.replace('__Q__', enc), hint: d.tSearch });
    if (d.qPeople) out.push({ label: d.tPeople.replace(':q', raw), icon: 'bi bi-people', href: d.qPeople.replace('__Q__', enc), hint: d.tSearch });
    return out;
  }
  function row(it, i) {
    var a = document.createElement('a');
    a.className = 'cmdk-item' + (i === on ? ' on' : '');
    a.href = it.href;
    a.setAttribute('role', 'option');
    a.id = 'cmdk-' + i;
    var ic = document.createElement('i'); ic.className = it.icon; a.appendChild(ic);
    var sp = document.createElement('span'); sp.textContent = it.label; a.appendChild(sp);
    if (it.hint) { var h = document.createElement('span'); h.className = 'hint'; h.textContent = it.hint; a.appendChild(h); }
    a.addEventListener('mousemove', function () { if (on !== i) { on = i; paint(); } });
    return a;
  }
  function group(title) { var g = document.createElement('div'); g.className = 'cmdk-group'; g.textContent = title; return g; }
  function render() {
    var q = norm(input.value.trim());
    var pages = items.map(function (it) { return { it: it, s: score(it.label, q) }; })
      .filter(function (x) { return x.s > 0; })
      .sort(function (a, b) { return b.s - a.s; })
      .map(function (x) { return x.it; });
    var finds = searches(q);
    shown = pages.concat(finds);
    on = Math.min(on, Math.max(shown.length - 1, 0));
    list.textContent = '';
    if (pages.length) list.appendChild(group(d.tGoto));
    pages.forEach(function (it, i) { list.appendChild(row(it, i)); });
    if (finds.length) list.appendChild(group(d.tSearch));
    finds.forEach(function (it, i) { list.appendChild(row(it, pages.length + i)); });
    empty.classList.toggle('d-none', shown.length > 0);
    input.setAttribute('aria-activedescendant', shown.length ? 'cmdk-' + on : '');
  }
  function paint() {
    list.querySelectorAll('.cmdk-item').forEach(function (a, i) { a.classList.toggle('on', i === on); });
    var cur = document.getElementById('cmdk-' + on);
    if (cur) { cur.scrollIntoView({ block: 'nearest' }); input.setAttribute('aria-activedescendant', cur.id); }
  }

  input.addEventListener('input', function () { on = 0; render(); });
  input.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowDown') { e.preventDefault(); on = (on + 1) % Math.max(shown.length, 1); paint(); }
    else if (e.key === 'ArrowUp') { e.preventDefault(); on = (on - 1 + shown.length) % Math.max(shown.length, 1); paint(); }
    else if (e.key === 'Enter' && shown[on]) { e.preventDefault(); window.location.href = shown[on].href; }
  });
  el.addEventListener('shown.bs.modal', function () { input.focus(); input.select(); });
  el.addEventListener('show.bs.modal', function () { input.value = ''; on = 0; render(); });

  function open() {
    var side = document.getElementById('sidebar');
    var oc = side && bootstrap.Offcanvas.getInstance(side);
    if (oc) oc.hide();
    modal.show();
  }
  document.querySelectorAll('[data-cmdk-open]').forEach(function (b) { b.addEventListener('click', open); });
  document.addEventListener('keydown', function (e) {
    if ((e.ctrlKey || e.metaKey) && !e.altKey && (e.key === 'k' || e.key === 'K')) {
      e.preventDefault();
      if (el.classList.contains('show')) modal.hide(); else open();
    }
  });
  // Show ⌘ K on Macs
  if (/Mac|iPhone|iPad/.test(navigator.platform || '')) {
    document.querySelectorAll('.sidebar-search kbd').forEach(function (k) { k.textContent = '⌘ K'; });
  }
})();
