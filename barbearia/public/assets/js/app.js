/* Comportamentos comuns (sem JS inline por causa da CSP). */
(function () {
  'use strict';
  var csrf = (document.querySelector('meta[name=csrf-token]') || {}).content || '';
  window.CSRF = csrf;
  window.BASE = (document.querySelector('meta[name=base-url]') || {}).content || '';

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-confirm]');
    if (t && !window.confirm(t.getAttribute('data-confirm'))) {
      e.preventDefault();
      e.stopPropagation();
    }
    if (e.target.closest('[data-menu]')) document.body.classList.toggle('menu-open');
    else if (document.body.classList.contains('menu-open') && !e.target.closest('.sidebar')) document.body.classList.remove('menu-open');
  }, true);

  // Envio duplo: desabilita o botão ao enviar
  document.addEventListener('submit', function (e) {
    var f = e.target;
    if (f.hasAttribute('data-nodisable')) return;
    setTimeout(function () {
      f.querySelectorAll('button[type=submit]:not([data-keep])').forEach(function (b) { b.disabled = true; });
    }, 0);
  });

  // Máscara de telefone brasileiro
  function maskPhone(v) {
    var d = v.replace(/\D/g, '');
    if (d.indexOf('55') === 0 && d.length > 11) d = d.slice(2);
    d = d.slice(0, 11);
    if (d.length > 6) return '(' + d.slice(0, 2) + ') ' + d.slice(2, d.length - 4) + '-' + d.slice(-4);
    if (d.length > 2) return '(' + d.slice(0, 2) + ') ' + d.slice(2);
    return d;
  }
  document.addEventListener('input', function (e) {
    if (e.target.matches('input[data-phone]')) e.target.value = maskPhone(e.target.value);
  });
  document.querySelectorAll('input[data-phone]').forEach(function (i) { if (i.value) i.value = maskPhone(i.value); });

  // Mostra/esconde blocos conforme um <select> (ex.: provedor do WhatsApp)
  document.querySelectorAll('select[data-toggle]').forEach(function (sel) {
    function apply() {
      document.querySelectorAll(sel.getAttribute('data-toggle')).forEach(function (el) {
        el.hidden = el.getAttribute('data-when') !== sel.value;
      });
    }
    sel.addEventListener('change', apply);
    apply();
  });

  // Flash some sozinho
  setTimeout(function () {
    document.querySelectorAll('.flash.ok').forEach(function (f) { f.style.display = 'none'; });
  }, 8000);

  // Enviar formulário de filtro ao mudar select/data
  document.querySelectorAll('form[data-autosubmit] select, form[data-autosubmit] input[type=date]').forEach(function (i) {
    i.addEventListener('change', function () { i.form.submit(); });
  });

  window.api = function (url, opts) {
    opts = opts || {};
    opts.headers = Object.assign({ 'X-CSRF-Token': csrf, 'Accept': 'application/json' }, opts.headers || {});
    return fetch(url, opts).then(function (r) { return r.json().then(function (j) { j._status = r.status; return j; }); });
  };
})();
