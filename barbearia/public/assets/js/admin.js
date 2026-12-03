/* Painel: agenda clicável, formulário de agendamento (horários livres e cliente) e totais. */
(function () {
  'use strict';
  var $ = function (s, r) { return (r || document).querySelector(s); };

  /* ----- agenda: clicar numa coluna vazia abre "novo agendamento" naquele horário ----- */
  document.querySelectorAll('.col-body[data-barber]').forEach(function (col) {
    col.addEventListener('click', function (e) {
      if (e.target.closest('.appt')) return;
      var rect = col.getBoundingClientRect();
      var ppm = parseFloat(col.dataset.ppm);
      var mins = parseInt(col.dataset.start, 10) + Math.floor((e.clientY - rect.top) / ppm / 15) * 15;
      var t = String(Math.floor(mins / 60)).padStart(2, '0') + ':' + String(mins % 60).padStart(2, '0');
      window.location.href = BASE + '/admin/agendamentos/novo?data=' + col.dataset.date + '&barbeiro=' + col.dataset.barber + '&hora=' + t;
    });
  });
  var nowLine = $('#nowline');
  if (nowLine) {
    var sc = $('.agenda');
    var top = parseFloat(nowLine.dataset.top);
    if (sc && top > 200) sc.scrollTop = top - 120;
  }

  /* ----- formulário de agendamento da equipe ----- */
  var form = $('#appt-form');
  if (form) {
    var slotsBox = $('#slots-box');
    var timeInput = form.elements.time;
    function load() {
      var services = Array.prototype.filter.call(form.querySelectorAll('input[name="services[]"]'), function (i) { return i.checked; })
        .map(function (i) { return i.value; }).join(',');
      var barber = form.elements.barber_id ? form.elements.barber_id.value : '';
      var date = form.elements.date.value;
      if (!services || !barber || !date) { slotsBox.innerHTML = '<span class="muted small">Escolha serviços, profissional e data para ver os horários livres.</span>'; return; }
      window.api(BASE + '/admin/api/slots?date=' + date + '&barber=' + barber + '&services=' + services).then(function (r) {
        slotsBox.innerHTML = '';
        if (!r.slots || !r.slots.length) { slotsBox.innerHTML = '<span class="muted small">Sem horários livres — use o campo de horário abaixo com "encaixe".</span>'; return; }
        r.slots.forEach(function (t) {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'chip' + (timeInput.value === t ? ' sel' : ''); b.textContent = t;
          b.addEventListener('click', function () { timeInput.value = t; load(); });
          slotsBox.appendChild(b);
        });
      });
    }
    form.addEventListener('change', function (e) { if (e.target.name !== 'time') load(); });
    timeInput.addEventListener('input', load);
    load();

    // total estimado
    var totalEl = $('#total');
    function total() {
      var t = 0, d = 0;
      form.querySelectorAll('input[name="services[]"]:checked').forEach(function (i) { t += parseFloat(i.dataset.price); d += parseInt(i.dataset.dur, 10); });
      totalEl.textContent = 'R$ ' + t.toFixed(2).replace('.', ',') + ' · ' + d + ' min';
    }
    form.addEventListener('change', total); total();

    // autocompletar cliente pelo telefone/nome
    var phone = form.elements.phone, nameI = form.elements.name, box = $('#cust-suggest');
    var timer;
    function suggest() {
      clearTimeout(timer);
      timer = setTimeout(function () {
        var q = phone.value.length >= 3 ? phone.value : nameI.value;
        if (q.length < 3) { box.innerHTML = ''; return; }
        window.api(BASE + '/admin/api/clientes?q=' + encodeURIComponent(q)).then(function (r) {
          box.innerHTML = '';
          (r.items || []).forEach(function (c) {
            var b = document.createElement('button'); b.type = 'button'; b.className = 'btn btn-sm btn-ghost';
            b.textContent = c.name + ' · ' + c.fmt;
            b.addEventListener('click', function () { nameI.value = c.name; phone.value = c.fmt; if (form.elements.email) form.elements.email.value = c.email || ''; box.innerHTML = ''; });
            box.appendChild(b);
          });
        });
      }, 250);
    }
    phone.addEventListener('input', suggest); nameI.addEventListener('input', suggest);
  }

  /* ----- remarcar na tela do agendamento ----- */
  var rs = $('#resched-form');
  if (rs) {
    var box2 = $('#resched-slots');
    function loadR() {
      var d = rs.elements.date.value;
      var barber = rs.elements.barber_id ? rs.elements.barber_id.value : rs.dataset.barber;
      if (!d) return;
      window.api(BASE + '/admin/api/slots?date=' + d + '&barber=' + barber + '&services=' + rs.dataset.services + '&exclude=' + rs.dataset.id).then(function (r) {
        box2.innerHTML = '';
        (r.slots || []).forEach(function (t) {
          var b = document.createElement('button'); b.type = 'button'; b.className = 'chip' + (rs.elements.time.value === t ? ' sel' : ''); b.textContent = t;
          b.addEventListener('click', function () { rs.elements.time.value = t; loadR(); });
          box2.appendChild(b);
        });
      });
    }
    rs.elements.date.addEventListener('change', loadR);
    if (rs.elements.barber_id) rs.elements.barber_id.addEventListener('change', loadR);
    loadR();
  }

  /* ----- venda/checkout: soma dos produtos ----- */
  var prods = document.querySelectorAll('input[data-product-price]');
  if (prods.length) {
    var out = $('#products-total');
    var upd = function () {
      var t = 0; prods.forEach(function (i) { t += (parseInt(i.value, 10) || 0) * parseFloat(i.dataset.productPrice); });
      out.textContent = 'R$ ' + t.toFixed(2).replace('.', ',');
    };
    prods.forEach(function (i) { i.addEventListener('input', upd); }); upd();
  }
})();
