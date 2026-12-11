(() => {
  'use strict';

  // ---------- configuração ----------
  const PREMIOS = [100, 200, 300, 500, 1000, 2000, 3000, 5000, 10000, 20000, 50000, 100000, 200000, 500000, 1000000];
  const SEGUROS = [4, 9]; // depois da 5ª e da 10ª pergunta o prêmio fica garantido
  const AREAS = {
    geografia:  { nome: 'Geografia',    ico: '🗺️', cor: '#2ec4b6' },
    portugues:  { nome: 'Português',    ico: '📚', cor: '#ff8fab' },
    leitura:    { nome: 'Interpretação de texto', curto: 'Interpretação', ico: '📖', cor: '#ffd23f' },
    historia:   { nome: 'História',     ico: '🏛️', cor: '#c8a2ff' },
    artes:      { nome: 'Artes',        ico: '🎨', cor: '#ff9f5a' },
    ciencias:   { nome: 'Ciências',     ico: '🔬', cor: '#7ee081' },
    matematica: { nome: 'Matemática',   ico: '➗', cor: '#7cc4ff' },
    logica:     { nome: 'Raciocínio lógico', curto: 'Lógica', ico: '🧩', cor: '#f4a6e0' },
  };
  const LETRAS = ['A', 'B', 'C', 'D'];
  const ACERTOS_MSG = ['Mandou bem!', 'Isso mesmo!', 'Excelente!', 'Você é demais!', 'Acertou em cheio!'];
  const ERROS_MSG = ['Não foi dessa vez.', 'Quase!', 'Ops, errou essa.'];

  // ---------- utilitários ----------
  const $ = (s) => document.querySelector(s);
  const fmt = (n) => '⭐ ' + n.toLocaleString('pt-BR');
  const rand = (n) => Math.floor(Math.random() * n);
  const embaralhar = (a) => { a = [...a]; for (let i = a.length - 1; i > 0; i--) { const j = rand(i + 1); [a[i], a[j]] = [a[j], a[i]]; } return a; };
  const sorteio = (a) => a[rand(a.length)];
  const store = {
    get(k, d) { try { const v = localStorage.getItem('dm_' + k); return v === null ? d : JSON.parse(v); } catch { return d; } },
    set(k, v) { try { localStorage.setItem('dm_' + k, JSON.stringify(v)); } catch { /* sem armazenamento */ } },
  };

  // ---------- som (gerado no aparelho, sem arquivos) ----------
  let ac = null;
  let somLigado = store.get('som', true);
  function tom(freq, ini, dur, tipo = 'sine', vol = 0.16) {
    if (!somLigado) return;
    try {
      ac = ac || new (window.AudioContext || window.webkitAudioContext)();
      const t = ac.currentTime + ini, o = ac.createOscillator(), g = ac.createGain();
      o.type = tipo; o.frequency.value = freq;
      g.gain.setValueAtTime(0.0001, t);
      g.gain.exponentialRampToValueAtTime(vol, t + 0.02);
      g.gain.exponentialRampToValueAtTime(0.0001, t + dur);
      o.connect(g); g.connect(ac.destination); o.start(t); o.stop(t + dur + 0.05);
    } catch { /* navegador sem áudio */ }
  }
  const som = {
    clique() { tom(520, 0, 0.08, 'triangle'); },
    ajuda() { tom(880, 0, 0.1); tom(1175, 0.1, 0.16); },
    acerto() { [523, 659, 784, 1047].forEach((f, i) => tom(f, i * 0.1, 0.22, 'triangle')); },
    erro() { tom(196, 0, 0.35, 'sawtooth', 0.1); tom(147, 0.18, 0.5, 'sawtooth', 0.1); },
    vitoria() { [523, 659, 784, 1047, 784, 1047, 1319].forEach((f, i) => tom(f, i * 0.13, 0.3, 'triangle')); },
  };
  function atualizaSom() { $('#btn-som').textContent = somLigado ? '🔊' : '🔇'; }

  // ---------- estado ----------
  let banco = [];
  let J = null; // jogo atual
  let timerPais = null;

  function mostrar(id) {
    document.querySelectorAll('.tela').forEach((t) => t.classList.toggle('ativa', t.id === id));
    window.scrollTo(0, 0);
  }

  // Caderninho das perguntas já vistas (fica guardado no celular).
  // Uma pergunta só volta depois que todas as outras do mesmo nível já saíram.
  let vistas = new Set(store.get('vistas', []));
  const hash = (s) => { let h = 5381; for (let i = 0; i < s.length; i++) h = ((h * 33) ^ s.charCodeAt(i)) >>> 0; return h.toString(36); };
  const chaveDe = (q) => hash([q.area, q.nivel, q.texto || '', q.pergunta, (q.figuras || []).join('/'), q.opcoes[0]].join('|'));
  function marcar(q, guardar = true) {
    vistas.add(q.chave);
    if (guardar) store.set('vistas', [...vistas]);
  }

  // Sorteia primeiro o assunto (para o jogo ficar variado) e depois a pergunta.
  function sortear(nivel, usadas, evitarArea) {
    const doNivel = banco.filter((q) => q.nivel === nivel && !usadas.has(q.id));
    let livres = doNivel.filter((q) => !vistas.has(q.chave));
    if (!livres.length) { // já saíram todas deste nível: começa um novo ciclo
      banco.filter((q) => q.nivel === nivel).forEach((q) => vistas.delete(q.chave));
      livres = doNivel;
    }
    const areas = [...new Set(livres.map((q) => q.area))];
    const opcoes = areas.filter((a) => a !== evitarArea);
    const area = sorteio(opcoes.length ? opcoes : areas);
    const pool = livres.filter((q) => q.area === area);
    return sorteio(pool.length ? pool : banco.filter((q) => !usadas.has(q.id)));
  }

  function montarLista() {
    const usadas = new Set();
    const lista = [];
    let anterior = null;
    for (let i = 0; i < PREMIOS.length; i++) {
      const q = sortear(Math.floor(i / 5) + 1, usadas, anterior);
      usadas.add(q.id); lista.push(q); anterior = q.area;
      if (q.texto) banco.filter((x) => x.texto === q.texto).forEach((x) => usadas.add(x.id)); // não repete o mesmo texto na partida
    }
    return { lista, usadas };
  }

  const valorErrar = (i) => (i > SEGUROS[1] ? PREMIOS[SEGUROS[1]] : i > SEGUROS[0] ? PREMIOS[SEGUROS[0]] : 0);
  const valorParar = (i) => (i > 0 ? PREMIOS[i - 1] : 0);

  // ---------- fluxo do jogo ----------
  function novoJogo() {
    const { lista, usadas } = montarLista();
    J = { lista, usadas, i: 0, acertos: 0, ajudas: { pular: 2, c50: 1, pais: 1 }, travado: false, q: null, ops: [] };
    mostrar('tela-jogo');
    carregar(lista[0]);
  }

  function carregar(q) {
    J.q = q;
    marcar(q);
    J.ops = embaralhar(q.opcoes.map((t, idx) => ({ t, ok: idx === 0, fora: false })));
    J.travado = false;
    desenhar();
  }

  function desenhar() {
    const { q, i } = J, a = AREAS[q.area];
    const chip = $('#area-chip');
    chip.textContent = `${a.ico} ${a.curto || a.nome}`;
    chip.style.setProperty('--cor', a.cor);
    $('#num').textContent = i + 1;

    $('#escada').innerHTML = PREMIOS.map((_, k) =>
      `<span class="${[k < i ? 'feito' : '', k === i ? 'atual' : '', SEGUROS.includes(k) ? 'cp' : ''].join(' ')}"></span>`).join('');
    $('#p-errar').textContent = fmt(valorErrar(i));
    $('#p-parar').textContent = fmt(valorParar(i));
    $('#p-acertar').textContent = fmt(PREMIOS[i]);

    $('#texto').hidden = !q.texto;
    $('#texto-p').textContent = q.texto || '';
    $('#pergunta').textContent = q.pergunta;
    const fig = $('#figuras');
    fig.innerHTML = '';
    (q.figuras || []).forEach((linha) => { const d = document.createElement('div'); d.textContent = linha; fig.appendChild(d); });
    fig.hidden = !q.figuras;

    const box = $('#opcoes');
    box.innerHTML = '';
    J.ops.forEach((o, k) => {
      const b = document.createElement('button');
      b.className = 'op' + (o.fora ? ' fora' : '');
      b.dataset.k = k;
      b.innerHTML = `<span class="letra">${LETRAS[k]}</span><span></span>`;
      b.lastChild.textContent = o.t;
      b.addEventListener('click', () => responder(k));
      box.appendChild(b);
    });

    $('#n-pular').textContent = J.ajudas.pular;
    $('#n-50').textContent = J.ajudas.c50;
    $('#n-pais').textContent = J.ajudas.pais;
    $('#aj-pular').disabled = J.ajudas.pular < 1;
    $('#aj-50').disabled = J.ajudas.c50 < 1;
    $('#aj-pais').disabled = J.ajudas.pais < 1;
    $('#ajudas').hidden = false;
    $('#feedback').hidden = true;
  }

  function responder(k) {
    if (J.travado || J.ops[k].fora) return;
    J.travado = true;
    som.clique();
    document.querySelectorAll('.op')[k].classList.add('sel');
    setTimeout(() => revelar(k), 1000);
  }

  function revelar(k) {
    const botoes = document.querySelectorAll('.op');
    const certa = J.ops.findIndex((o) => o.ok);
    const acertou = J.ops[k].ok;
    botoes.forEach((b) => b.classList.remove('sel'));
    botoes[certa].classList.add('certa');
    if (!acertou) botoes[k].classList.add('errada');

    const fb = $('#feedback');
    fb.classList.toggle('erro', !acertou);
    $('#ajudas').hidden = true;
    fb.hidden = false;

    if (acertou) {
      som.acerto();
      J.acertos++;
      const ultima = J.i === PREMIOS.length - 1;
      $('#fb-ico').textContent = '🎉';
      $('#fb-tit').textContent = sorteio(ACERTOS_MSG);
      $('#fb-txt').textContent = ultima ? 'Você chegou ao milhão!' : `Você garantiu ${fmt(PREMIOS[J.i])}.`;
      $('#btn-continuar').textContent = ultima ? 'Receber o prêmio 🏆' : 'Próxima pergunta';
      $('#btn-continuar').onclick = () => (ultima ? fim('vitoria') : proxima());
    } else {
      som.erro();
      $('#fb-ico').textContent = '🦉';
      $('#fb-tit').textContent = sorteio(ERROS_MSG);
      $('#fb-txt').textContent = `A resposta certa era: ${J.ops[certa].t}`;
      $('#btn-continuar').textContent = 'Ver resultado';
      $('#btn-continuar').onclick = () => fim('erro');
    }
  }

  function proxima() {
    J.i++;
    carregar(J.lista[J.i]);
    window.scrollTo(0, 0);
  }

  // ---------- ajudas ----------
  function pular() {
    if (J.travado || J.ajudas.pular < 1) return;
    J.ajudas.pular--;
    som.ajuda();
    const nivel = Math.floor(J.i / 5) + 1;
    const nova = sortear(nivel, J.usadas, J.q.area);
    J.usadas.add(nova.id);
    if (nova.texto) banco.filter((x) => x.texto === nova.texto).forEach((x) => J.usadas.add(x.id));
    J.lista[J.i] = nova;
    carregar(nova);
  }

  function cinquenta() {
    if (J.travado || J.ajudas.c50 < 1) return;
    J.ajudas.c50--;
    som.ajuda();
    const erradas = J.ops.map((o, k) => (o.ok ? -1 : k)).filter((k) => k >= 0);
    embaralhar(erradas).slice(0, 2).forEach((k) => { J.ops[k].fora = true; });
    desenhar();
  }

  function abrirPais() {
    if (J.travado || J.ajudas.pais < 1) return;
    J.ajudas.pais--;
    som.ajuda();
    desenhar();
    let t = 30;
    $('#tempo').textContent = t;
    $('#modal-pais').hidden = false;
    clearInterval(timerPais);
    timerPais = setInterval(() => {
      t--;
      $('#tempo').textContent = Math.max(t, 0);
      if (t <= 0) { clearInterval(timerPais); som.erro(); }
    }, 1000);
  }
  function fecharPais() { clearInterval(timerPais); $('#modal-pais').hidden = true; }

  function pedirParada() {
    if (J.travado) return;
    $('#parar-txt').textContent = `Se parar agora, você leva ${fmt(valorParar(J.i))} e o jogo termina.`;
    $('#modal-parar').hidden = false;
  }

  // ---------- fim de jogo ----------
  function fim(tipo) {
    const ganho = tipo === 'vitoria' ? PREMIOS[PREMIOS.length - 1] : tipo === 'parou' ? valorParar(J.i) : valorErrar(J.i);
    const recorde = Math.max(store.get('recorde', 0), ganho);
    store.set('recorde', recorde);

    const t = {
      vitoria: ['🏆', 'Você é milionário!', 'Incrível! Você respondeu as 15 perguntas e ganhou o grande prêmio!'],
      parou:   ['🤝', 'Boa decisão!', 'Você parou a tempo e guardou suas estrelas.'],
      erro:    ['🦉', 'Quase lá!', ganho > 0
        ? `Você errou na pergunta ${J.i + 1}, mas levou as estrelas do último ponto seguro.`
        : 'Não desanime! A cada partida você aprende algo novo. Tente de novo!'],
    }[tipo];
    $('#fim-ico').textContent = t[0];
    $('#fim-tit').textContent = t[1];
    $('#fim-sub').textContent = t[2];
    $('#fim-valor').textContent = fmt(ganho);
    $('#st-acertos').textContent = `${J.acertos} de ${PREMIOS.length}`;
    $('#st-recorde').textContent = fmt(recorde);
    $('#recorde').textContent = fmt(recorde);

    const conf = $('#confete');
    conf.innerHTML = '';
    if (tipo === 'vitoria') {
      som.vitoria();
      const cores = ['#ffd23f', '#ff5d8f', '#4cc9f0', '#80ed99', '#c77dff', '#ff9f1c'];
      for (let k = 0; k < 46; k++) {
        const s = document.createElement('span');
        s.style.left = rand(100) + '%';
        s.style.background = sorteio(cores);
        s.style.animationDuration = 2.2 + Math.random() * 2.6 + 's';
        s.style.animationDelay = Math.random() * 0.9 + 's';
        s.style.transform = `rotate(${rand(360)}deg)`;
        conf.appendChild(s);
      }
    }
    mostrar('tela-fim');
  }

  // ---------- início ----------
  function mostraVistas() {
    const atuais = banco.filter((q) => vistas.has(q.chave)).length;
    $('#vistas-n').textContent = atuais.toLocaleString('pt-BR');
    $('#vistas-total').textContent = banco.length.toLocaleString('pt-BR');
  }

  function montaInicio() {
    $('#recorde').textContent = fmt(store.get('recorde', 0));
    mostraVistas();
    $('#areas-lista').innerHTML = Object.values(AREAS).map((a) => `<span>${a.ico} ${a.nome}</span>`).join('');
  }

  async function iniciar() {
    atualizaSom();
    montaInicio();
    $('#btn-som').addEventListener('click', () => { somLigado = !somLigado; store.set('som', somLigado); atualizaSom(); som.clique(); });
    $('#btn-jogar').addEventListener('click', () => { som.clique(); novoJogo(); });
    $('#btn-de-novo').addEventListener('click', () => { som.clique(); novoJogo(); });
    $('#btn-inicio').addEventListener('click', () => { montaInicio(); mostrar('tela-inicio'); });
    $('#aj-pular').addEventListener('click', pular);
    $('#aj-50').addEventListener('click', cinquenta);
    $('#aj-pais').addEventListener('click', abrirPais);
    $('#aj-parar').addEventListener('click', pedirParada);
    $('#fechar-pais').addEventListener('click', fecharPais);
    $('#btn-zerar').addEventListener('click', () => {
      if (!confirm('Zerar a memória das perguntas já vistas? Elas poderão aparecer de novo.')) return;
      vistas = new Set(); store.set('vistas', []); mostraVistas();
    });
    $('#parar-nao').addEventListener('click', () => { $('#modal-parar').hidden = true; });
    $('#parar-sim').addEventListener('click', () => { $('#modal-parar').hidden = true; fim('parou'); });

    try {
      const r = await fetch('perguntas.json');
      banco = (await r.json()).map((q, id) => ({ ...q, id, chave: chaveDe(q) }));
      mostraVistas();
    } catch {
      $('#btn-jogar').disabled = true;
      $('.sub').textContent = 'Não consegui carregar as perguntas. Abra o jogo pelo endereço do site.';
    }

    if ('serviceWorker' in navigator && location.protocol.startsWith('http')) {
      navigator.serviceWorker.register('sw.js')
        .then(() => navigator.serviceWorker.ready)
        .then(() => { $('#status-offline').hidden = false; })
        .catch(() => { /* sem offline, mas o jogo funciona */ });
    }
  }

  // gancho para testes automáticos
  window.__DM = {
    estado: () => J, banco: () => banco, testar: (q) => { J.lista[J.i] = q; carregar(q); },
    simular(n) { // joga n partidas "no papel" e devolve a chave das perguntas de cada uma
      const salvo = vistas; vistas = new Set(); const jogos = [];
      for (let g = 0; g < n; g++) { const { lista } = montarLista(); lista.forEach((q) => marcar(q, false)); jogos.push(lista.map((q) => q.chave)); }
      vistas = salvo; return jogos;
    },
  };

  iniciar();
})();
