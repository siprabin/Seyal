/* Team chat: live updates by polling, sending without reload, edit/delete, day separators, @mention suggestions.
   Works with views/chat/_conversation.php. Without JS the composer still posts and the page reloads. */
(function () {
  'use strict';
  var log = document.querySelector('[data-chat]');
  if (!log) return;

  var cid = log.getAttribute('data-c');
  var lastId = parseInt(log.getAttribute('data-last'), 10) || 0;
  var firstId = parseInt(log.getAttribute('data-first'), 10) || 0;
  var since = log.getAttribute('data-ts');
  var isMember = log.getAttribute('data-member') === '1';
  var me = log.getAttribute('data-me');
  var interval = parseInt(log.getAttribute('data-interval'), 10) || 3500;
  var T = JSON.parse(log.getAttribute('data-text') || '{}');
  var form = document.querySelector('[data-chat-form]');
  var input = form && form.querySelector('[data-chat-input]');
  var errorBox = form && form.querySelector('[data-chat-error]');
  var pollCount = 0, failures = 0, timer = null, busy = false;

  function withParams(url, params) {
    var u = new URL(url, window.location.href);
    Object.keys(params).forEach(function (k) { u.searchParams.set(k, params[k]); });
    return u.toString();
  }
  function getJson(url) {
    return fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json().then(function (j) { if (!r.ok || !j.ok) throw new Error(j.error || 'Error'); return j; }); });
  }
  function toNode(html) {
    var t = document.createElement('template');
    t.innerHTML = html.trim();
    return t.content.firstChild;
  }
  function nearBottom() { return log.scrollHeight - log.scrollTop - log.clientHeight < 120; }
  function scrollBottom() { log.scrollTop = log.scrollHeight; }

  // Day separators and grouping of messages from the same person within 5 minutes.
  function decorate() {
    log.querySelectorAll('.chat-divider-day').forEach(function (d) { d.remove(); });
    var prev = null;
    log.querySelectorAll('.chat-msg').forEach(function (m) {
      var day = m.getAttribute('data-day');
      if (!prev || prev.getAttribute('data-day') !== day) {
        var d = document.createElement('div');
        d.className = 'chat-divider chat-divider-day';
        var s = document.createElement('span');
        s.textContent = m.getAttribute('data-day-label');
        d.appendChild(s);
        m.parentNode.insertBefore(d, m);
        prev = null;
      }
      var cont = prev && prev.getAttribute('data-user') === m.getAttribute('data-user')
        && (m.getAttribute('data-ts') - prev.getAttribute('data-ts')) < 300
        && !(m.previousElementSibling && m.previousElementSibling.hasAttribute('data-chat-new-divider'));
      m.classList.toggle('cont', !!cont);
      prev = m;
    });
  }

  function addMessages(list, opts) {
    if (!list || !list.length) return;
    var none = log.querySelector('[data-chat-none]');
    if (none) none.remove();
    var stick = opts.forceScroll || nearBottom();
    var fromOthers = false;
    list.forEach(function (item) {
      if (document.getElementById('m' + item.id)) return;
      var node = toNode(item.html);
      if (node.getAttribute('data-user') !== me) fromOthers = true;
      log.appendChild(node);
      if (item.id > lastId) lastId = item.id;
    });
    decorate();
    if (stick) scrollBottom();
    else if (fromOthers) showJump();
  }
  function replaceMessages(list) {
    (list || []).forEach(function (item) {
      var old = document.getElementById('m' + item.id);
      if (old && !old.classList.contains('editing')) old.replaceWith(toNode(item.html));
    });
    decorate();
  }

  // "New messages" pill when someone writes while you are reading older messages.
  var jump = null;
  function showJump() {
    if (!jump) {
      jump = document.createElement('button');
      jump.type = 'button';
      jump.className = 'btn btn-primary btn-sm chat-jump shadow';
      jump.innerHTML = '<i class="bi bi-arrow-down"></i> ';
      jump.appendChild(document.createTextNode(T.newMessages || 'New messages'));
      jump.addEventListener('click', function () { scrollBottom(); hideJump(); });
      log.parentNode.insertBefore(jump, log.nextSibling);
    }
    jump.classList.remove('d-none');
  }
  function hideJump() { if (jump) jump.classList.add('d-none'); }
  log.addEventListener('scroll', function () { if (nearBottom()) hideJump(); });

  // Sidebar unread counts.
  function updateSidebar(unread) {
    document.querySelectorAll('.chat-item[data-cid]').forEach(function (a) {
      var id = a.getAttribute('data-cid');
      var u = unread[id] || { n: 0, m: 0 };
      var muted = a.classList.contains('muted');
      var n = id === cid ? 0 : (muted ? u.m : u.n);
      var b = a.querySelector('[data-unread]');
      if (b) {
        b.textContent = n;
        b.classList.toggle('d-none', !n);
        b.classList.toggle('bg-danger', u.m > 0);
        b.classList.toggle('bg-secondary', !u.m);
      }
      a.classList.toggle('unread', n > 0 && !muted);
    });
  }

  function schedule(ms) {
    clearTimeout(timer);
    timer = setTimeout(poll, ms);
  }
  function poll() {
    if (document.hidden) { schedule(interval); return; }
    if (busy) { schedule(interval); return; }
    busy = true;
    pollCount++;
    var params = { c: cid, after: lastId, since: since };
    if (isMember && document.hasFocus()) params.read = 1;
    if (pollCount % 3 === 1) params.side = 1;
    getJson(withParams(log.getAttribute('data-poll-url'), params)).then(function (j) {
      failures = 0;
      since = j.ts;
      addMessages(j.messages, {});
      replaceMessages(j.changed);
      if (j.unread) updateSidebar(j.unread);
      if (typeof j.total === 'number' && window.seyalChatBadge) window.seyalChatBadge(j.total);
      if (errorBox && errorBox.getAttribute('data-offline')) { errorBox.classList.add('d-none'); errorBox.removeAttribute('data-offline'); }
      if (j.archived && form) window.location.reload();
    }).catch(function () {
      failures++;
      if (errorBox && failures > 2) { errorBox.textContent = T.offline || ''; errorBox.classList.remove('d-none'); errorBox.setAttribute('data-offline', '1'); }
    }).then(function () {
      busy = false;
      // Back off gently while the connection is failing.
      schedule(Math.min(interval * Math.pow(2, Math.min(failures, 4)), 60000));
    });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden) schedule(200); });
  window.addEventListener('focus', function () { schedule(200); });

  // Older messages.
  log.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-chat-older]');
    if (!btn) return;
    btn.disabled = true;
    getJson(withParams(log.getAttribute('data-history-url'), { c: cid, before: firstId })).then(function (j) {
      var wrap = log.querySelector('[data-chat-older-wrap]');
      var anchor = wrap.nextSibling;
      var h = log.scrollHeight;
      j.messages.forEach(function (item) {
        if (document.getElementById('m' + item.id)) return;
        log.insertBefore(toNode(item.html), anchor);
        if (!firstId || item.id < firstId) firstId = item.id;
      });
      if (!j.more) wrap.remove(); else btn.disabled = false;
      decorate();
      log.scrollTop += log.scrollHeight - h;
    }).catch(function () { btn.disabled = false; });
  });

  // Edit and delete own messages.
  log.addEventListener('click', function (e) {
    var del = e.target.closest('[data-chat-delete]');
    var edit = e.target.closest('[data-chat-edit]');
    var msg = (del || edit) && (del || edit).closest('.chat-msg');
    if (!msg) return;
    var id = msg.getAttribute('data-id');
    if (del) {
      if (!window.confirm(T.deleteConfirm || '?')) return;
      window.appPost(withParams(log.getAttribute('data-delete-url'), { id: id }), {}).then(function (j) { replaceMessages([j.message]); })
        .catch(function (err) { window.alert(err.message); });
      return;
    }
    if (msg.classList.contains('editing')) return;
    var raw = msg.querySelector('template.chat-raw');
    var text = msg.querySelector('.chat-text');
    msg.classList.add('editing');
    var box = document.createElement('div');
    box.className = 'chat-edit-box';
    var ta = document.createElement('textarea');
    ta.className = 'form-control form-control-sm';
    ta.dir = 'auto';
    ta.rows = 3;
    ta.value = raw ? raw.content.textContent : text.textContent;
    var save = document.createElement('button');
    save.type = 'button'; save.className = 'btn btn-primary btn-sm mt-1'; save.textContent = T.save || 'Save';
    var cancel = document.createElement('button');
    cancel.type = 'button'; cancel.className = 'btn btn-link btn-sm mt-1'; cancel.textContent = T.cancel || 'Cancel';
    box.appendChild(ta); box.appendChild(save); box.appendChild(cancel);
    text.classList.add('d-none');
    text.parentNode.appendChild(box);
    ta.focus();
    function close() { box.remove(); text.classList.remove('d-none'); msg.classList.remove('editing'); }
    cancel.addEventListener('click', close);
    function submit() {
      save.disabled = true;
      window.appPost(withParams(log.getAttribute('data-edit-url'), { id: id }), { body: ta.value }).then(function (j) {
        msg.classList.remove('editing');
        replaceMessages([j.message]);
      }).catch(function (err) { save.disabled = false; window.alert(err.message); });
    }
    save.addEventListener('click', submit);
    ta.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape') close();
      if (ev.key === 'Enter' && !ev.shiftKey && !ev.isComposing) { ev.preventDefault(); submit(); }
    });
  });

  // Sending.
  if (form && input) {
    var autoSize = function () { input.style.height = 'auto'; input.style.height = Math.min(input.scrollHeight, 200) + 'px'; };
    input.addEventListener('input', autoSize);
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var body = input.value;
      if (!body.trim()) return;
      var btn = form.querySelector('button:not([type=button])');
      btn.disabled = true;
      errorBox.classList.add('d-none');
      window.appPost(log.getAttribute('data-post-url'), { body: body }).then(function (j) {
        input.value = '';
        autoSize();
        var divider = log.querySelector('[data-chat-new-divider]');
        if (divider) divider.remove();
        addMessages(j.messages, { forceScroll: true });
      }).catch(function (err) {
        errorBox.textContent = err.message || T.sendFailed;
        errorBox.classList.remove('d-none');
      }).then(function () { btn.disabled = false; input.focus(); });
    });

    // @mention suggestions.
    var people = [];
    try { people = JSON.parse((document.getElementById('chat-mentions') || {}).textContent || '[]'); } catch (err) { people = []; }
    var suggest = form.querySelector('[data-chat-suggest]');
    var matches = [], pick = 0, atPos = -1;
    function mentionQuery() {
      var upto = input.value.slice(0, input.selectionStart);
      var m = /(^|[\s(])@([^\s@]{0,30})$/.exec(upto);
      if (!m) return null;
      atPos = upto.length - m[2].length - 1;
      return m[2].toLowerCase();
    }
    function renderSuggest() {
      suggest.innerHTML = '';
      matches.forEach(function (p, i) {
        var b = document.createElement('button');
        b.type = 'button';
        b.className = 'list-group-item list-group-item-action py-1' + (i === pick ? ' active' : '');
        b.setAttribute('role', 'option');
        b.textContent = '@' + p.name;
        b.addEventListener('mousedown', function (ev) { ev.preventDefault(); choose(i); });
        suggest.appendChild(b);
      });
      suggest.classList.toggle('d-none', !matches.length);
    }
    function closeSuggest() { matches = []; suggest.classList.add('d-none'); }
    function choose(i) {
      var p = matches[i];
      if (!p) return;
      var before = input.value.slice(0, atPos);
      var after = input.value.slice(input.selectionStart);
      input.value = before + '@' + p.name + ' ' + after;
      var pos = (before + '@' + p.name + ' ').length;
      input.setSelectionRange(pos, pos);
      closeSuggest();
      input.focus();
    }
    input.addEventListener('input', function () {
      var q = mentionQuery();
      if (q === null) { closeSuggest(); return; }
      matches = people.filter(function (p) {
        var n = p.name.toLowerCase();
        return n.indexOf(q) === 0 || n.indexOf(' ' + q) !== -1;
      }).slice(0, 8);
      pick = 0;
      renderSuggest();
    });
    input.addEventListener('blur', function () { setTimeout(closeSuggest, 150); });
    input.addEventListener('keydown', function (e) {
      if (matches.length && !suggest.classList.contains('d-none')) {
        if (e.key === 'ArrowDown') { e.preventDefault(); pick = (pick + 1) % matches.length; renderSuggest(); return; }
        if (e.key === 'ArrowUp') { e.preventDefault(); pick = (pick - 1 + matches.length) % matches.length; renderSuggest(); return; }
        if (e.key === 'Enter' || e.key === 'Tab') { e.preventDefault(); choose(pick); return; }
        if (e.key === 'Escape') { closeSuggest(); return; }
      }
      if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
        e.preventDefault();
        form.requestSubmit ? form.requestSubmit() : form.dispatchEvent(new Event('submit', { cancelable: true }));
      }
    });
  }

  // Open at the first unread message, a linked message (#m123), or the newest.
  decorate();
  var target = window.location.hash && document.getElementById(window.location.hash.slice(1));
  var divider = log.querySelector('[data-chat-new-divider]');
  if (target && target.classList.contains('chat-msg')) {
    target.scrollIntoView({ block: 'center' });
    target.classList.add('flash');
  } else if (divider) {
    log.scrollTop = divider.offsetTop - log.offsetTop - 40;
  } else {
    scrollBottom();
  }
  if (input && window.matchMedia('(min-width: 768px)').matches) input.focus();
  schedule(interval);
})();
