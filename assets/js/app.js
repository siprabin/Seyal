/* Small progressive enhancements. Every page also works without JS except the Kanban drag. */
(function () {
  'use strict';

  // Confirm before destructive actions: <form data-confirm="Delete this?">
  document.addEventListener('submit', function (e) {
    var msg = e.target.getAttribute('data-confirm');
    if (msg && !window.confirm(msg)) {
      e.preventDefault();
    }
  });
  // ...and on links and single buttons: <a href="..." data-confirm="This file has sensitive data.">
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[data-confirm], button[data-confirm]');
    if (a && !window.confirm(a.getAttribute('data-confirm'))) {
      e.preventDefault();
    }
  });

  // Copy a field's text: <button data-copy="#fieldId" data-copied="Copied">
  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('[data-copy]');
    if (!btn) return;
    var field = document.querySelector(btn.getAttribute('data-copy'));
    if (!field) return;
    var done = function () {
      var label = btn.getAttribute('data-copied');
      if (label) { btn.textContent = label; }
    };
    field.select();
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(field.value).then(done, function () { document.execCommand('copy'); done(); });
    } else {
      document.execCommand('copy');
      done();
    }
  });

  // Auto-submit filter forms when a select changes: <form class="js-autosubmit">
  document.querySelectorAll('form.js-autosubmit select, form.js-autosubmit input[type=checkbox]').forEach(function (el) {
    el.addEventListener('change', function () { el.form.submit(); });
  });

  // Ask for a reason when a due/target date is changed on an existing record.
  document.querySelectorAll('[data-reason-for]').forEach(function (wrap) {
    var input = document.getElementById(wrap.getAttribute('data-reason-for'));
    if (!input) return;
    var original = input.getAttribute('data-original') || '';
    var reason = wrap.querySelector('input,textarea');
    function sync() {
      var changed = original !== '' && input.value !== original;
      wrap.classList.toggle('d-none', !changed);
      if (reason) reason.required = changed;
    }
    input.addEventListener('change', sync);
    input.addEventListener('input', sync);
    sync();
  });

  // POST helper for AJAX calls (adds CSRF + AJAX headers).
  window.appPost = function (url, data) {
    var body = new URLSearchParams(data);
    body.append('_csrf', window.APP.csrf);
    return fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body,
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || 'Error'); return j; });
    });
  };

  // Link that takes what was typed in its form along: <a href="…" data-carry="title,due_date">
  // (e.g. "More options" next to the quick-add subtask row opens the full form already filled in).
  document.addEventListener('click', function (e) {
    var link = e.target.closest ? e.target.closest('a[data-carry]') : null;
    var form = link && link.closest('form');
    if (!form) return;
    var url = new URL(link.href, window.location.href);
    link.getAttribute('data-carry').split(',').forEach(function (name) {
      var field = form.elements[name.trim()];
      if (field && field.value !== '') url.searchParams.set(name.trim(), field.value);
    });
    e.preventDefault();
    window.location.href = url.toString();
  });

  // Hours + minutes picker (views/partials/duration_input.php): quick-pick buttons, and when only
  // one half is chosen the other becomes 0 (so "– h 30 min" is read as 30 minutes).
  document.querySelectorAll('.duration-input').forEach(function (box) {
    var h = box.querySelector('[name$="_h"]');
    var m = box.querySelector('[name$="_m"]');
    if (!h || !m) return;
    function fill(other) { if (other.value === '') other.value = '0'; }
    h.addEventListener('change', function () { if (h.value !== '') fill(m); });
    m.addEventListener('change', function () { if (m.value !== '') fill(h); });
    box.querySelectorAll('.duration-quick').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var total = parseInt(btn.getAttribute('data-minutes'), 10) || 0;
        h.value = String(Math.floor(total / 60));
        m.value = String(total % 60);
        h.dispatchEvent(new Event('change', { bubbles: true }));
      });
    });
  });

  // Multi-select filter dropdowns (views/partials/multi_select.php): search inside the list, clear,
  // and apply automatically when the dropdown closes after something changed.
  document.querySelectorAll('[data-multi-select]').forEach(function (box) {
    var changed = false;
    box.addEventListener('change', function (e) { if (e.target.type === 'checkbox') changed = true; });
    var search = box.querySelector('[data-multi-search]');
    if (search) {
      search.addEventListener('input', function () {
        var q = search.value.toLowerCase();
        box.querySelectorAll('[data-multi-item]').forEach(function (item) {
          item.style.display = item.textContent.toLowerCase().indexOf(q) === -1 ? 'none' : '';
        });
      });
    }
    var clear = box.querySelector('[data-multi-clear]');
    if (clear) {
      clear.addEventListener('click', function () {
        box.querySelectorAll('input[type=checkbox]').forEach(function (c) { c.checked = false; });
        changed = true;
      });
    }
    box.addEventListener('hidden.bs.dropdown', function () {
      var form = box.closest('form');
      if (changed && form) form.submit();
    });
  });

  // Type to filter a list: <input data-filter-list="#list"> hides [data-filter-item] rows that don't match.
  document.querySelectorAll('input[data-filter-list]').forEach(function (input) {
    var list = document.querySelector(input.getAttribute('data-filter-list'));
    if (!list) return;
    input.addEventListener('input', function () {
      var q = input.value.toLowerCase();
      list.querySelectorAll('[data-filter-item]').forEach(function (item) {
        item.style.display = item.textContent.toLowerCase().indexOf(q) === -1 ? 'none' : '';
      });
    });
  });

  // Enable Bootstrap tooltips.
  if (window.bootstrap) {
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });
  }
})();

/*
 * Location at Start Day / Close Day: <form data-location="ask|required">.
 * Asks the browser for the position, adds it as hidden fields, then submits. With "ask" the form is sent
 * even when the person blocks location (the status is recorded); with "required" it is not.
 * Browsers only allow location on HTTPS pages (and on localhost).
 */
(function () {
  'use strict';
  var t = (window.APP && window.APP.t) || {};

  function field(form, name, value) {
    var input = form.querySelector('input[name="' + name + '"]');
    if (!input) {
      input = document.createElement('input');
      input.type = 'hidden';
      input.name = name;
      form.appendChild(input);
    }
    input.value = value;
  }

  document.querySelectorAll('form[data-location]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.getAttribute('data-loc-done')) return;   // second pass: really submit
      e.preventDefault();
      var required = form.getAttribute('data-location') === 'required';
      var btn = form.querySelector('button:not([type]), button[type="submit"]');
      var btnHtml = btn ? btn.innerHTML : '';

      function send(status) {
        field(form, 'loc_status', status);
        form.setAttribute('data-loc-done', '1');
        form.submit();
      }
      function fail(status) {
        if (required) {
          if (btn) { btn.disabled = false; btn.innerHTML = btnHtml; }
          window.alert(t.locationRequired || 'Location is required.');
          return;
        }
        send(status);
      }

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span> ' + (t.locating || '');
      }
      if (!navigator.geolocation || window.isSecureContext === false) {
        fail('unsupported');
        return;
      }
      navigator.geolocation.getCurrentPosition(function (pos) {
        field(form, 'loc_lat', pos.coords.latitude);
        field(form, 'loc_lng', pos.coords.longitude);
        field(form, 'loc_acc', pos.coords.accuracy);
        send('ok');
      }, function (err) {
        fail(err.code === 1 ? 'denied' : (err.code === 3 ? 'timeout' : 'unavailable'));
      }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 60000 });
    });
  });
})();

/* Collapsible sidebar on desktop. The state is kept per browser; <head> applies it before the page paints. */
(function () {
  'use strict';
  var root = document.documentElement;
  var toggles = document.querySelectorAll('[data-sidebar-toggle]');
  if (!toggles.length) return;
  var placement = root.getAttribute('dir') === 'rtl' ? 'left' : 'right';

  var desktop = window.matchMedia('(min-width: 992px)');
  function iconsOnly() {   // on phones the menu is a full-width slide-in panel, never icons-only
    return root.classList.contains('sidebar-collapsed') && desktop.matches;
  }

  // A menu item shows its full label as a tooltip when the menu is collapsed to icons,
  // or when the label is too long for the menu and is cut off with "…".
  var tips = [];
  if (window.bootstrap) {
    document.querySelectorAll('.sidebar-nav .nav-link').forEach(function (link) {
      var label = link.querySelector('span:not(.badge)');
      if (!label) return;
      tips.push(new bootstrap.Tooltip(link, { title: label.textContent, placement: placement, trigger: 'hover focus' }));
      link.addEventListener('show.bs.tooltip', function (e) {
        var cutOff = label.scrollWidth > label.clientWidth + 1;
        if (!iconsOnly() && !cutOff) e.preventDefault();
      });
    });
  }

  function sync() {
    var collapsed = root.classList.contains('sidebar-collapsed');
    toggles.forEach(function (b) { b.setAttribute('aria-expanded', collapsed ? 'false' : 'true'); });
    tips.forEach(function (t) { t.hide(); });
  }
  if (desktop.addEventListener) desktop.addEventListener('change', sync);

  toggles.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var collapsed = root.classList.toggle('sidebar-collapsed');
      try { localStorage.setItem('seyal.sidebar', collapsed ? 'collapsed' : 'expanded'); } catch (e) {}
      sync();
    });
  });
  sync();
})();

/* Show/hide a block with a switch: <input data-toggle-target="#id"> */
(function () {
  'use strict';
  document.querySelectorAll('[data-toggle-target]').forEach(function (sw) {
    var target = document.querySelector(sw.getAttribute('data-toggle-target'));
    if (!target) return;
    function sync() { target.classList.toggle('d-none', !sw.checked); }
    sw.addEventListener('change', sync);
    sync();
  });
  // Live clock on the Start Day screen.
  var clock = document.getElementById('clock');
  if (clock) {
    setInterval(function () {
      clock.textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
    }, 15000);
  }

  // Chat unread badge in the menu (and in the tab title), refreshed every 30 seconds while the tab is in view.
  // An open conversation (assets/js/chat.js) updates it as part of its own, faster checks.
  var chatBadge = document.querySelector('[data-badge="chat"]');
  if (chatBadge && window.APP.chatBadgeUrl) {
    var baseTitle = document.title.replace(/^\(\d+\) /, '');
    window.seyalChatBadge = function (n) {
      chatBadge.textContent = n;
      chatBadge.classList.toggle('d-none', !n);
      document.title = (n ? '(' + n + ') ' : '') + baseTitle;
    };
    window.seyalChatBadge(parseInt(chatBadge.textContent, 10) || 0);
    if (!document.querySelector('[data-chat]')) {
      var checkBadge = function () {
        if (document.hidden) return;
        fetch(window.APP.chatBadgeUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
          .then(function (r) { return r.ok ? r.json() : null; })
          .then(function (j) { if (j && j.ok) window.seyalChatBadge(j.total); })
          .catch(function () {});
      };
      setInterval(checkBadge, window.APP.chatBadgeMs || 30000);
      document.addEventListener('visibilitychange', function () { if (!document.hidden) checkBadge(); });
    }
  }

  // Leave request form: "To" follows "From", and the half-day choice shows only for one date
  // of a leave type that allows half days.
  document.querySelectorAll('[data-leave-form]').forEach(function (box) {
    var type = box.querySelector('[name="leave_type_id"]');
    var from = box.querySelector('[name="from_date"]');
    var to = box.querySelector('[name="to_date"]');
    var halfRow = box.querySelector('[data-half-row]');
    var halfTypes = (box.getAttribute('data-half-types') || '').split(',');
    var sync = function () {
      var oneDay = from.value && (!to.value || to.value === from.value);
      var show = oneDay && halfTypes.indexOf(type.value) !== -1;
      halfRow.classList.toggle('d-none', !show);
      if (!show) {
        var full = halfRow.querySelector('[value="none"]');
        if (full) full.checked = true;
      }
    };
    from.addEventListener('change', function () {
      if (!to.value || to.value < from.value) to.value = from.value;
      to.min = from.value;
      sync();
    });
    to.addEventListener('change', sync);
    type.addEventListener('change', sync);
    sync();
  });
  // Salary form: live take-home estimate from the server, and "Fill from CTC".
  document.querySelectorAll('[data-salary-form]').forEach(function (form) {
    var url = form.getAttribute('data-preview-url');
    var box = form.querySelector('[data-salary-preview]');
    var busy = form.querySelector('[data-salary-busy]');
    var warn = form.querySelector('[data-salary-warnings]');
    var timer = null, seq = 0;
    function post(fill) {
      var data = new FormData(form);
      if (fill) { data.append('fill', '1'); }
      var mine = ++seq;
      if (busy) { busy.classList.remove('d-none'); }
      return fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
        .then(function (j) {
          if (mine !== seq) { return; }
          if (j.amounts) {
            form.querySelectorAll('[data-salary-amount]').forEach(function (inp) {
              var id = inp.getAttribute('data-salary-amount');
              inp.value = j.amounts[id] !== undefined ? Math.round(j.amounts[id]) : '';
            });
          }
          if (warn && j.warnings !== undefined) {
            warn.textContent = '';
            j.warnings.forEach(function (w) {
              var d = document.createElement('div'); d.className = 'text-warning-emphasis'; d.textContent = w; warn.appendChild(d);
            });
          }
          if (box && j.html !== undefined) { box.innerHTML = j.html; }
        })
        .catch(function () {})
        .then(function () { if (mine === seq && busy) { busy.classList.add('d-none'); } });
    }
    form.addEventListener('input', function (e) {
      if (!e.target.name || e.target.name === 'reason' || e.target.name === 'effective_from' || e.target.name === 'fill_mode') { return; }
      clearTimeout(timer);
      timer = setTimeout(function () { post(false); }, 400);
    });
    var regime = form.querySelector('[data-salary-regime]');
    var oldOnly = form.querySelector('[data-salary-old-only]');
    if (regime && oldOnly) {
      regime.addEventListener('change', function () { oldOnly.hidden = regime.value !== 'old'; post(false); });
    }
    var amount = form.querySelector('[name="fill_amount"]');
    var amountLabel = form.querySelector('[data-salary-amount-label]');
    form.querySelectorAll('[data-salary-mode]').forEach(function (radio) {
      radio.addEventListener('change', function () {
        if (!radio.checked) { return; }
        amountLabel.textContent = form.querySelector('label[for="' + radio.id + '"]').textContent;
        form.querySelectorAll('[data-salary-help]').forEach(function (h) { h.hidden = h.getAttribute('data-salary-help') !== radio.value; });
        amount.value = '';
        amount.focus();
      });
    });
    var fill = form.querySelector('[data-salary-fill]');
    if (fill) {
      fill.addEventListener('click', function () {
        if (!amount.value || Number(amount.value) <= 0) { amount.focus(); amount.reportValidity && amount.reportValidity(); return; }
        post(true);
      });
      amount.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); fill.click(); }
      });
    }
  });
  // Payroll adjustments: deductions are never taxable, and suggest deduction names.
  document.querySelectorAll('[data-adj-row]').forEach(function (row) {
    var kind = row.querySelector('[data-adj-kind]');
    var tax = row.querySelector('[data-adj-taxable]');
    var label = row.querySelector('input[list]');
    if (!kind) { return; }
    kind.addEventListener('change', function () {
      if (tax) { tax.hidden = kind.value === 'deduction'; }
      if (label) { label.setAttribute('list', 'adj-' + kind.value); }
    });
  });
  // New joiner form: gross, take-home and CTC for the salary entered.
  document.querySelectorAll('[data-salary-quote]').forEach(function (box) {
    var form = box.closest('form');
    var out = box.querySelector('[data-quote-box]');
    var url = box.getAttribute('data-quote-url');
    var timer = null, seq = 0;
    function post() {
      var data = new FormData();
      ['_csrf', 'offer_fill_amount', 'pt_state'].forEach(function (n) {
        var el = form.querySelector('[name="' + n + '"]');
        if (el) { data.append(n, el.value); }
      });
      var mode = form.querySelector('[name="offer_fill_mode"]:checked');
      data.append('offer_fill_mode', mode ? mode.value : 'ctc');
      var mine = ++seq;
      fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
        .then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
        .then(function (j) { if (mine === seq && j.html !== undefined) { out.innerHTML = j.html; } })
        .catch(function () {});
    }
    function later() { clearTimeout(timer); timer = setTimeout(post, 400); }
    form.addEventListener('input', function (e) {
      var n = e.target.name;
      if (n === 'offer_fill_amount' || n === 'offer_fill_mode' || n === 'pt_state') { later(); }
    });
    form.addEventListener('change', function (e) {
      if (e.target.name === 'offer_fill_mode' || e.target.name === 'pt_state') { later(); }
    });
    var amt = form.querySelector('[name="offer_fill_amount"]');
    if (amt) {
      amt.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); post(); } });
      if (amt.value) { post(); }
    }
    var send = form.querySelector('#send_offer');
    if (send && amt) {
      send.addEventListener('change', function () { amt.required = send.checked; });
      amt.required = send.checked;
    }
  });
})();
