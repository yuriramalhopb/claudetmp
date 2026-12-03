/* Assistente de agendamento: serviços → profissional → data/hora → dados. */
(function () {
  'use strict';
  var bootEl = document.getElementById('boot');
  if (!bootEl) return;
  var boot = JSON.parse(bootEl.textContent);
  var $ = function (s, r) { return (r || document).querySelector(s); };
  var money = function (v) { return 'R$ ' + v.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
  var DOW = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];

  var state = { services: [], barber: 0, date: '', time: '', step: 1 };
  var svcById = {};
  boot.services.forEach(function (s) { svcById[s.id] = s; });
  var barberById = {};
  boot.barbers.forEach(function (b) { barberById[b.id] = b; });

  function priceFor(sid, barberId) {
    var s = svcById[sid], b = barberById[barberId];
    var ov = b && b.ov[sid];
    return { price: ov && ov.price != null ? ov.price : s.price, dur: ov && ov.dur != null ? ov.dur : s.dur };
  }
  function totals(barberId) {
    var p = 0, d = 0;
    state.services.forEach(function (id) { var x = priceFor(id, barberId); p += x.price; d += x.dur; });
    return { price: p, dur: d };
  }
  function eligibleBarbers() {
    return boot.barbers.filter(function (b) { return state.services.every(function (id) { return b.ov.hasOwnProperty(id); }); });
  }

  var panes = [1, 2, 3, 4].map(function (i) { return $('#step' + i); });
  function show(step) {
    state.step = step;
    panes.forEach(function (p, i) { p.hidden = i + 1 !== step; });
    document.querySelectorAll('.steps span').forEach(function (s, i) { s.classList.toggle('on', i < step); });
    window.scrollTo({ top: 0, behavior: 'smooth' });
    updateSummary();
  }

  /* passo 1 */
  var list = $('#svc-list');
  var lastCat = '';
  boot.services.forEach(function (s) {
    if (s.cat !== lastCat) {
      var h = document.createElement('div'); h.className = 'cat-title'; h.textContent = s.cat; list.appendChild(h); lastCat = s.cat;
    }
    var l = document.createElement('label'); l.className = 'opt'; l.dataset.id = s.id;
    l.innerHTML = '<input type="checkbox"><div><strong></strong><div class="meta"></div></div><div class="price"></div>';
    l.querySelector('strong').textContent = s.name;
    l.querySelector('.meta').textContent = s.dur + ' min' + (s.desc ? ' · ' + s.desc : '');
    l.querySelector('.price').textContent = money(s.price);
    l.querySelector('input').addEventListener('change', function (e) {
      var i = state.services.indexOf(s.id);
      if (e.target.checked && i < 0) state.services.push(s.id);
      if (!e.target.checked && i >= 0) state.services.splice(i, 1);
      l.classList.toggle('sel', e.target.checked);
      state.barber = 0; state.date = ''; state.time = '';
      updateSummary();
    });
    list.appendChild(l);
  });
  function preselect() {
    if (boot.pre.service && svcById[boot.pre.service]) {
      var el = list.querySelector('[data-id="' + boot.pre.service + '"] input');
      el.checked = true; el.dispatchEvent(new Event('change'));
    }
  }

  /* passo 2 */
  function renderBarbers() {
    var wrap = $('#barber-list'); wrap.innerHTML = '';
    var el = eligibleBarbers();
    function add(id, name, sub, photo) {
      var l = document.createElement('label'); l.className = 'opt' + (state.barber === id ? ' sel' : '');
      l.innerHTML = '<input type="radio" name="barber"><div class="row"><div class="avatar" style="width:48px;height:48px;font-size:1.2rem;margin:0"></div><div><strong></strong><div class="meta"></div></div></div><div class="price"></div>';
      var av = l.querySelector('.avatar');
      if (photo) { av.innerHTML = ''; var im = document.createElement('img'); im.src = photo; im.alt = ''; im.style.cssText = 'width:100%;height:100%;border-radius:50%;object-fit:cover'; av.appendChild(im); }
      else av.textContent = name.charAt(0);
      l.querySelector('strong').textContent = name;
      l.querySelector('.meta').textContent = sub;
      var t = totals(id);
      l.querySelector('.price').textContent = money(t.price);
      l.addEventListener('click', function () { state.barber = id; state.date = ''; state.time = ''; renderBarbers(); updateSummary(); });
      wrap.appendChild(l);
    }
    if (el.length > 1) add(0, 'Sem preferência', 'O primeiro horário livre entre os profissionais', '');
    el.forEach(function (b) { add(b.id, b.name, (b.rating ? '★ ' + b.rating + ' · ' : '') + (b.bio || ''), b.photo); });
    if (!el.length) wrap.innerHTML = '<p class="muted">Nenhum profissional realiza todos esses serviços juntos. Volte e escolha menos serviços.</p>';
    if (el.length === 1 && state.barber === 0) { state.barber = el[0].id; renderBarbers(); updateSummary(); }
  }

  /* passo 3 */
  function ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }
  function qs() { return 'services=' + state.services.join(',') + '&barber=' + state.barber; }
  function renderDays() {
    var wrap = $('#day-list'); wrap.innerHTML = '<span class="muted">Carregando…</span>'; $('#time-list').innerHTML = '';
    var count = Math.min(boot.maxDays + 1, 45);
    window.api(BASE + '/api/days?from=' + ymd(new Date()) + '&count=' + count + '&' + qs()).then(function (r) {
      wrap.innerHTML = '';
      var any = false;
      Object.keys(r.days).forEach(function (d) {
        var dt = new Date(d + 'T12:00:00');
        var b = document.createElement('button'); b.type = 'button'; b.className = 'chip day-chip' + (state.date === d ? ' sel' : '');
        b.innerHTML = '<small>' + DOW[dt.getDay()] + '</small><strong>' + String(dt.getDate()).padStart(2, '0') + '/' + String(dt.getMonth() + 1).padStart(2, '0') + '</strong>';
        if (!r.days[d]) b.disabled = true; else any = true;
        b.addEventListener('click', function () { state.date = d; state.time = ''; renderDays(); renderTimes(); updateSummary(); });
        wrap.appendChild(b);
      });
      if (!any) wrap.innerHTML = '<p class="muted">Sem horários livres nos próximos dias. Fale com a gente pelo WhatsApp.</p>';
      if (state.date) renderTimes();
    });
  }
  function renderTimes() {
    var wrap = $('#time-list'); wrap.innerHTML = '<span class="muted">Carregando horários…</span>';
    window.api(BASE + '/api/slots?date=' + state.date + '&' + qs()).then(function (r) {
      wrap.innerHTML = '';
      if (!r.slots.length) wrap.innerHTML = '<p class="muted">Sem horários nesse dia.</p>';
      r.slots.forEach(function (t) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'chip' + (state.time === t ? ' sel' : ''); b.textContent = t;
        b.addEventListener('click', function () { state.time = t; renderTimes(); updateSummary(); });
        wrap.appendChild(b);
      });
    });
  }

  /* resumo fixo + navegação */
  var next = $('#next'), back = $('#back'), sum = $('#sum-text');
  function updateSummary() {
    var t = totals(state.barber || (eligibleBarbers()[0] || {}).id || 0);
    var parts = [];
    if (state.services.length) parts.push(state.services.length + ' serviço(s) · ' + t.dur + ' min · ' + money(t.price));
    if (state.barber) parts.push(barberById[state.barber].name);
    if (state.date && state.time) parts.push(state.date.split('-').reverse().join('/') + ' às ' + state.time);
    sum.textContent = parts.join(' — ') || 'Escolha os serviços';
    var ok = (state.step === 1 && state.services.length) || (state.step === 2 && (state.barber || eligibleBarbers().length > 1)) ||
      (state.step === 3 && state.date && state.time) || state.step === 4;
    next.disabled = !ok;
    next.textContent = state.step === 4 ? 'Confirmar agendamento' : 'Continuar';
    back.hidden = state.step === 1;
  }
  next.addEventListener('click', function () {
    if (state.step === 1) { renderBarbers(); show(2); }
    else if (state.step === 2) { renderDays(); show(3); }
    else if (state.step === 3) { show(4); }
    else submit();
  });
  back.addEventListener('click', function () { if (state.step > 1) show(state.step - 1); });

  function submit() {
    var f = $('#book-form');
    if (!f.reportValidity()) return;
    next.disabled = true; next.textContent = 'Agendando…';
    var fd = new FormData(f);
    fd.set('services', state.services.join(','));
    fd.set('barber', state.barber);
    fd.set('date', state.date);
    fd.set('time', state.time);
    fd.set('optin', f.optin.checked ? '1' : '');
    window.api(BASE + '/api/agendar', { method: 'POST', body: fd }).then(function (r) {
      if (r.ok) { window.location.href = r.url; return; }
      var e = $('#book-error'); e.textContent = r.error || 'Não foi possível agendar.'; e.hidden = false;
      next.disabled = false; next.textContent = 'Confirmar agendamento';
      if (r._status === 422 && /hor[aá]rio/i.test(r.error || '')) { show(3); renderDays(); }
    }).catch(function () {
      var e = $('#book-error'); e.textContent = 'Sem conexão. Tente de novo.'; e.hidden = false;
      next.disabled = false; next.textContent = 'Confirmar agendamento';
    });
  }

  preselect();
  show(1);
})();
