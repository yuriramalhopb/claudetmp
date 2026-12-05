(function () {
  var root = document.documentElement;
  var btn = document.getElementById('theme-toggle');
  if (btn) btn.addEventListener('click', function () {
    var cur = root.getAttribute('data-theme') || (matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark');
    var next = cur === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    try { localStorage.setItem('alterarad-theme', next); } catch (e) {}
  });

  // tooltip dos gráficos: qualquer elemento com data-tip
  var tip = document.createElement('div');
  tip.className = 'tip'; tip.setAttribute('role', 'tooltip'); tip.hidden = true;
  document.body.appendChild(tip);
  function show(el, x, y) {
    tip.textContent = el.getAttribute('data-tip'); tip.hidden = false;
    var w = tip.offsetWidth;
    tip.style.left = Math.min(window.innerWidth - w - 8, Math.max(8, x - w / 2)) + 'px';
    tip.style.top = (y - tip.offsetHeight - 12) + 'px';
  }
  document.addEventListener('mousemove', function (ev) {
    var el = ev.target.closest && ev.target.closest('[data-tip]');
    if (!el || el.classList.contains('rail-link')) { tip.hidden = true; return; }
    show(el, ev.clientX, ev.clientY);
  });
  document.addEventListener('focusin', function (ev) {
    var el = ev.target.closest && ev.target.closest('[data-tip]');
    if (el && !el.classList.contains('rail-link')) { var r = el.getBoundingClientRect(); show(el, r.left + r.width / 2, r.top); }
  });
  document.addEventListener('focusout', function () { tip.hidden = true; });
  document.addEventListener('mouseleave', function () { tip.hidden = true; });

  // imprimir / salvar PDF (relatório executivo)
  document.querySelectorAll('[data-print]').forEach(function (a) { a.addEventListener('click', function (ev) { ev.preventDefault(); window.print(); }); });

  // confirmação em ações destrutivas
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) { if (!confirm(f.getAttribute('data-confirm'))) ev.preventDefault(); });
  });

  // contador da justificativa
  var reason = document.getElementById('reason');
  var counter = document.getElementById('reason-count');
  if (reason && counter) {
    var upd = function () { counter.textContent = reason.value.trim().length + '/10 mín.'; counter.classList.toggle('ok', reason.value.trim().length >= 10); };
    reason.addEventListener('input', upd); upd();
  }

  // destaca campos alterados no formulário de edição
  document.querySelectorAll('[data-orig]').forEach(function (inp) {
    var mark = function () { inp.closest('.field').classList.toggle('changed', inp.value.trim() !== inp.getAttribute('data-orig')); };
    inp.addEventListener('input', mark); mark();
  });
})();
