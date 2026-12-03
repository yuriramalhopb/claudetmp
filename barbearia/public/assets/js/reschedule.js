/* Remarcação pelo cliente (link do WhatsApp). */
(function () {
  'use strict';
  var el = document.getElementById('boot');
  if (!el) return;
  var boot = JSON.parse(el.textContent);
  var state = { date: '', time: '' };
  var DOW = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'];
  var days = document.getElementById('day-list'), times = document.getElementById('time-list');
  var btn = document.getElementById('confirm'), err = document.getElementById('err');
  function ymd(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0'); }

  function loadDays() {
    var count = Math.min(boot.maxDays + 1, 45);
    window.api(BASE + '/api/days?appt=' + boot.token + '&from=' + ymd(new Date()) + '&count=' + count).then(function (r) {
      days.innerHTML = '';
      Object.keys(r.days).forEach(function (d) {
        var dt = new Date(d + 'T12:00:00');
        var b = document.createElement('button'); b.type = 'button'; b.className = 'chip day-chip' + (state.date === d ? ' sel' : '');
        b.innerHTML = '<small>' + DOW[dt.getDay()] + '</small><strong>' + String(dt.getDate()).padStart(2, '0') + '/' + String(dt.getMonth() + 1).padStart(2, '0') + '</strong>';
        if (!r.days[d]) b.disabled = true;
        b.addEventListener('click', function () { state.date = d; state.time = ''; loadDays(); loadTimes(); upd(); });
        days.appendChild(b);
      });
    });
  }
  function loadTimes() {
    if (!state.date) return;
    window.api(BASE + '/api/slots?appt=' + boot.token + '&date=' + state.date).then(function (r) {
      times.innerHTML = r.slots.length ? '' : '<p class="muted">Sem horários nesse dia.</p>';
      r.slots.forEach(function (t) {
        var b = document.createElement('button'); b.type = 'button'; b.className = 'chip' + (state.time === t ? ' sel' : ''); b.textContent = t;
        b.addEventListener('click', function () { state.time = t; loadTimes(); upd(); });
        times.appendChild(b);
      });
    });
  }
  function upd() { btn.disabled = !(state.date && state.time); }
  btn.addEventListener('click', function () {
    btn.disabled = true;
    var fd = new FormData(); fd.set('date', state.date); fd.set('time', state.time);
    window.api(BASE + '/agendamento/' + boot.token + '/remarcar', { method: 'POST', body: fd }).then(function (r) {
      if (r.ok) { window.location.href = r.url; return; }
      err.textContent = r.error || 'Não foi possível remarcar.'; err.hidden = false; btn.disabled = false; loadDays(); loadTimes();
    });
  });
  loadDays(); upd();
})();
