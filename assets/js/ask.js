// Ask AI panel (views/partials/ask_panel.php). Answers arrive as HTML the server has already
// made safe (ai_markdown_html()); questions are shown as plain text.
(function () {
  'use strict';
  var panel = document.getElementById('askPanel');
  if (!panel) return;

  var thread = panel.querySelector('[data-ask-thread]');
  var intro = panel.querySelector('[data-ask-intro]');
  var form = panel.querySelector('[data-ask-form]');
  var box = form.querySelector('textarea');
  var button = form.querySelector('button[type=submit]');
  var store = 'seyal.ask';
  var ids = [];      // ids of this conversation's answered questions, sent back as context
  var busy = false;

  function bubble(cls, html, text) {
    var el = document.createElement('div');
    el.className = 'ask-msg ' + cls;
    if (text !== undefined) el.textContent = text; else el.innerHTML = html;
    thread.appendChild(el);
    thread.scrollTop = thread.scrollHeight;
    return el;
  }

  function save() {
    try {
      var copy = thread.cloneNode(true);
      var i = copy.querySelector('[data-ask-intro]');
      if (i) i.remove();
      sessionStorage.setItem(store, JSON.stringify({ ids: ids, html: copy.innerHTML }));
    } catch (e) {}
  }

  function reset() {
    ids = [];
    thread.innerHTML = '';
    thread.appendChild(intro);
    intro.hidden = false;
    try { sessionStorage.removeItem(store); } catch (e) {}
  }

  function ask(question) {
    question = question.trim();
    if (!question || busy) return;
    busy = true;
    button.disabled = true;
    intro.hidden = true;
    bubble('ask-q', null, question);
    var wait = bubble('ask-a ask-wait', '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>');
    wait.appendChild(document.createTextNode(panel.getAttribute('data-thinking')));
    box.value = '';
    window.appPost(panel.getAttribute('data-ask-url'), { question: question, context: ids.join(',') })
      .then(function (j) {
        wait.classList.remove('ask-wait');
        wait.innerHTML = j.html;
        ids.push(j.id);
        if (ids.length > 6) ids.shift();
      })
      .catch(function (err) {
        wait.classList.remove('ask-wait');
        wait.classList.add('ask-error');
        wait.textContent = err && err.message && err.message !== 'Error' ? err.message : panel.getAttribute('data-error');
      })
      .then(function () {
        busy = false;
        button.disabled = false;
        thread.scrollTop = thread.scrollHeight;
        save();
        box.focus();
      });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    ask(box.value);
  });
  box.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      e.preventDefault();
      ask(box.value);
    }
  });
  panel.addEventListener('click', function (e) {
    var s = e.target.closest('[data-ask-suggest]');
    if (s) ask(s.textContent);
    if (e.target.closest('[data-ask-new]')) { reset(); box.focus(); }
    if (e.target.closest('[data-ask-history]')) showHistory();
  });
  panel.addEventListener('shown.bs.offcanvas', function () { box.focus(); });

  function showHistory() {
    fetch(panel.getAttribute('data-history-url'), { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (!j.ok) throw new Error(j.error);
        reset();
        if (!j.items.length) return;
        intro.hidden = true;
        j.items.forEach(function (it) {
          var q = bubble('ask-q', null, it.question);
          q.title = it.when;
          bubble('ask-a', it.html);
        });
        save();
      })
      .catch(function () { bubble('ask-a ask-error', null, panel.getAttribute('data-error')); });
  }

  // Keep the conversation while moving between pages (this browser tab only).
  try {
    var saved = JSON.parse(sessionStorage.getItem(store) || 'null');
    if (saved && saved.html) {
      intro.hidden = true;
      thread.insertAdjacentHTML('beforeend', saved.html);
      ids = saved.ids || [];
      thread.querySelectorAll('.ask-wait').forEach(function (el) { el.remove(); });
    }
  } catch (e) {}
})();
