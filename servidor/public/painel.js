const $ = id => document.getElementById(id);
// Depois de entrar pela tela de login, a página pode ter sido aberta com a senha embutida na
// própria URL (truque para o navegador guardar a credencial) — o navegador até limpa o que
// aparece na barra de endereço, mas o fetch() ainda recusa URLs relativas nessa situação. Por
// isso toda chamada à API usa o endereço completo (origin + pasta), que nunca carrega credencial.
const BASE = location.origin + location.pathname.replace(/[^/]*$/, '');
const mapa = L.map('mapa').setView([-15.8, -47.9], 4);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '© OpenStreetMap', referrerPolicy: 'strict-origin-when-cross-origin'
}).addTo(mapa);
const camada = L.layerGroup().addTo(mapa);
mapa.createPane('pontosPane');
mapa.getPane('pontosPane').style.zIndex = 350; // abaixo da linha, das paradas e dos marcadores
const telaPontos = L.canvas({ padding: 0.5, pane: 'pontosPane' }); // canvas: leve mesmo aos milhares de pontos
const camadaPontos = L.layerGroup();
const SVG = 'http://www.w3.org/2000/svg';

let grupo = { pessoas: [], admin: false, eu: '', fuso: 'America/Sao_Paulo', agora: 0 };
let selecionado = null;   // login, ou null para "todos"
let pontos = [];          // [lat, lon, ts] do dia, para a repetição
let marcaReplay = null;
let animacao = null;
let pedido = 0;           // descarta respostas antigas
let enquadrado = '';
let trecho = null;        // {de, ate} quando se está vendo só um horário
let trechoDe = '';        // pessoa+dia em que o recorte foi pedido
let formViagem = '';      // pessoa+dia que preencheu o formulário de compartilhar
let ultimaRota = null;    // para redesenhar os pontos sem buscar de novo ao marcar/desmarcar

// Todo texto vindo do servidor entra como texto, nunca como HTML
function el(nome, atributos = {}, ...filhos) {
  const e = document.createElement(nome);
  for (const [k, v] of Object.entries(atributos)) e.setAttribute(k, v);
  e.append(...filhos);
  return e;
}
function svg(nome, atributos = {}) {
  const e = document.createElementNS(SVG, nome);
  for (const [k, v] of Object.entries(atributos)) e.setAttribute(k, v);
  return e;
}
const km = v => v.toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' km';
const hora = ts => new Date(ts * 1000).toLocaleTimeString('pt-BR', { timeZone: grupo.fuso, hour: '2-digit', minute: '2-digit' });
const diaCurto = d => d.slice(8) + '/' + d.slice(5, 7);
const iniciais = nome => nome.replace(/\(.*\)/, '').trim().split(/\s+/).slice(0, 2).map(p => p[0].toUpperCase()).join('');
function duracao(s) {
  const min = Math.round(s / 60);
  return min < 60 ? `${min} min` : `${Math.floor(min / 60)} h ${String(min % 60).padStart(2, '0')}`;
}
function ha(ts) {
  const s = Math.max(0, grupo.agora - ts);
  if (s < 300) return 'agora';
  if (s < 3600) return `há ${Math.floor(s / 60)} min`;
  if (s < 86400) return `há ${Math.floor(s / 3600)} h`;
  return `há ${Math.floor(s / 86400)} dia(s)`;
}
// O celular manda um sinal a cada 5-10 min quando parado, mas em modo de economia de bateria
// (Doze) o Android atrasa esse alarme de propósito — às vezes bem além de 15 min, se o celular
// ficar muito tempo parado e com a tela apagada. 30 min dá folga para não marcar
// "desconectado" à toa numa situação normal.
const LIMITE_CONECTADO_S = 1800;
const conectado = u => !!u && grupo.agora - u.ts <= LIMITE_CONECTADO_S;
// Abre o Google Maps bem naquele ponto; se houver Street View ali perto, ele já mostra a imagem
function linkMaps(lat, lon) {
  return `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${lat},${lon}`;
}
function conteudoPonto(titulo, lat, lon) {
  return el('span', {}, titulo, el('br'),
    el('a', { href: linkMaps(lat, lon), target: '_blank', rel: 'noopener' }, 'Ver a imagem do local ↗'));
}
function marca(lat, lon, texto, classe = '', tamanho = 32) {
  const icone = L.divIcon({ className: '', iconSize: [tamanho, tamanho], html: el('div', { class: 'marca ' + classe }, texto) });
  const m = L.marker([lat, lon], { icon: icone });
  m.on('add', () => {
    const d = m.getElement().firstChild;
    d.style.width = d.style.height = tamanho + 'px';
  });
  return m;
}

async function buscar(parametros) {
  const r = await fetch(BASE + 'api.php?' + new URLSearchParams(parametros));
  if (!r.ok) throw new Error('erro ' + r.status);
  return r.json();
}

// Usado tanto na lista "Pessoas" (só admin) quanto no detalhe do dia (todo mundo vê a própria)
function textoConexao(u) {
  const liga = conectado(u);
  const rotulo = !u ? 'Nunca conectado' : liga ? 'Conectado' : 'Desconectado';
  return { liga, texto: !u ? rotulo : `${rotulo} · ${ha(u.ts)}` + (u.bateria === null ? '' : ` · bateria ${u.bateria}%`) };
}

function mostrarPessoas() {
  $('secao-pessoas').hidden = !grupo.admin;
  const foco = document.activeElement?.dataset?.login;
  const online = grupo.pessoas.filter(p => conectado(p.ultimo));
  $('resumo-conexao').textContent = grupo.pessoas.length
    ? `${online.length} de ${grupo.pessoas.length} conectado(s) agora`
    : '';
  $('pessoas').replaceChildren(...grupo.pessoas.map(p => {
    const u = p.ultimo;
    const { liga, texto: estado } = textoConexao(u);
    const botao = el('button', { type: 'button', class: 'pessoa', 'data-login': p.login, 'aria-pressed': p.login === selecionado },
      el('span', { class: 'avatar', 'aria-hidden': 'true' }, iniciais(p.nome)),
      el('span', {}, el('strong', {}, p.nome),
        el('small', { class: liga ? 'ativo' : '' }, el('span', { class: 'ponto-status' }), estado)));
    botao.addEventListener('click', () => escolher(p.login));
    return el('li', {}, botao);
  }));
  if (foco) $('pessoas').querySelector(`[data-login="${CSS.escape(foco)}"]`)?.focus();
}

function escolher(login) {
  pararRepeticao();
  selecionado = login;
  enquadrado = '';
  carregar();
}

function limpar() {
  camada.clearLayers();
  camadaPontos.clearLayers();
  marcaReplay = null;
}

/** Um pontinho em cada posição recebida nesse dia; ao tocar, mostra o horário e um link pro Google Maps. */
function mostrarPontos() {
  camadaPontos.clearLayers();
  if (!ultimaRota || !$('ver-pontos').checked) {
    mapa.removeLayer(camadaPontos);
    return;
  }
  ultimaRota.trechos.forEach(t => t.forEach(([lat, lon, ts]) => {
    L.circleMarker([lat, lon], { renderer: telaPontos, radius: 5, weight: 1.5, color: '#fff', fillColor: '#2a78d6', fillOpacity: .9 })
      .bindPopup(conteudoPonto(hora(ts), lat, lon))
      .addTo(camadaPontos);
  }));
  camadaPontos.addTo(mapa);
}
$('ver-pontos').addEventListener('change', mostrarPontos);

function mostrarTodos() {
  limpar();
  $('detalhe').hidden = true;
  $('quem').hidden = true;
  $('repeticao').hidden = true;
  pontos = [];
  ultimaRota = null;
  const marcas = grupo.pessoas.filter(p => p.ultimo).map(p =>
    marca(p.ultimo.lat, p.ultimo.lon, iniciais(p.nome), '', 36)
      .bindTooltip(el('span', {}, `${p.nome} · ${ha(p.ultimo.ts)}`))
      .on('click', () => escolher(p.login))
      .addTo(camada));
  if (marcas.length && enquadrado !== 'todos') {
    mapa.fitBounds(L.featureGroup(marcas).getBounds(), { padding: [40, 40], maxZoom: 15 });
    enquadrado = 'todos';
  }
}

function mostrarDia(r) {
  limpar();
  $('detalhe').hidden = false;
  const pessoa = grupo.pessoas.find(p => p.login === r.dispositivo);
  $('nome').textContent = pessoa?.nome ?? r.dispositivo;
  // Fica sobre o mapa: no celular o nome acima dos números sai da tela
  const [, mes, diaDoMes] = r.dia.split('-');
  $('quem').textContent = [$('nome').textContent, `${diaDoMes}/${mes}`,
    trecho && `${trecho.de || '00:00'}–${trecho.ate || '23:59'}`].filter(Boolean).join(' · ');
  $('quem').hidden = false;
  // Status de agora (conectado/bateria) só faz sentido olhando o dia de hoje
  const { liga, texto } = textoConexao(pessoa?.ultimo ?? null);
  $('status-conexao').textContent = r.dia === $('dia').dataset.hoje ? texto : '';
  $('status-conexao').className = 'suave' + (liga ? ' ativo' : '');
  $('depois').disabled = r.dia >= $('dia').dataset.hoje;
  $('gpx').href = BASE + 'api.php?' + new URLSearchParams({ dia: r.dia, disp: r.dispositivo, formato: 'gpx',
    ...Object.fromEntries(Object.entries(trecho ?? {}).filter(([, v]) => v)) });

  const vazio = !r.ultimo;
  const recorte = trecho ? `Só o trecho ${trecho.de || '00:00'}–${trecho.ate || '23:59'}. ` : '';
  $('aviso').textContent = recorte + (!vazio ? `Das ${hora(r.inicio)} às ${hora(r.ultimo.ts)}`
    : trecho ? 'Sem dados nesse horário.' : 'Sem dados neste dia.');
  $('n-km').textContent = vazio ? '–' : km(r.km);
  $('n-movimento').textContent = vazio ? '–' : duracao(r.movimento_s);
  $('n-parado').textContent = vazio ? '–' : duracao(r.parado_s);
  $('n-media').textContent = r.vel_media === null ? '–' : r.vel_media + ' km/h';
  $('n-max').textContent = r.vel_max === null ? '–' : r.vel_max + ' km/h';

  const antes = pontos[Number($('tempo').value)]?.[2];
  const noFim = Number($('tempo').value) >= pontos.length - 1;
  pontos = r.trechos.flat();
  $('repeticao').hidden = pontos.length < 2;
  $('tempo').max = Math.max(0, pontos.length - 1);
  const indice = enquadrado && !noFim && antes ? pontos.findIndex(p => p[2] >= antes) : -1;
  $('tempo').value = indice >= 0 ? indice : $('tempo').max;
  $('momento').textContent = pontos.length ? hora(pontos[Number($('tempo').value)][2]) : '--:--';

  // interactive: false — senão a linha fica por cima e "rouba" o clique dos pontos e paradas embaixo dela
  const linhas = r.trechos.map(t => L.polyline(t.map(p => [p[0], p[1]]), { color: '#2a78d6', weight: 5, interactive: false }).addTo(camada));
  ultimaRota = r;
  mostrarPontos();
  r.paradas.forEach(p => L.circleMarker([p.lat, p.lon], { radius: 8, color: '#fff', weight: 2, fillColor: '#eb6834', fillOpacity: 1 })
    .bindPopup(conteudoPonto(`Parado das ${hora(p.de)} às ${hora(p.ate)}`, p.lat, p.lon)).addTo(camada));
  if (!vazio) {
    const primeiro = r.trechos[0][0];
    marca(primeiro[0], primeiro[1], 'I', '', 24)
      .bindPopup(conteudoPonto('Início ' + hora(r.inicio), primeiro[0], primeiro[1])).addTo(camada);
    marca(r.ultimo.lat, r.ultimo.lon, iniciais($('nome').textContent), '', 36)
      .bindPopup(conteudoPonto('Última posição ' + hora(r.ultimo.ts), r.ultimo.lat, r.ultimo.lon)).addTo(camada);
    // Enquadra só ao abrir ou trocar de dia, para não desfazer o zoom
    const chave = r.dia + r.dispositivo;
    if (enquadrado !== chave) {
      // Folga para a etiqueta do nome (em cima) e a barra de repetição (embaixo) não cobrirem o trajeto
      mapa.fitBounds(L.featureGroup(linhas).getBounds().extend([r.ultimo.lat, r.ultimo.lon]),
        { paddingTopLeft: [40, 80], paddingBottomRight: [40, pontos.length > 1 ? 110 : 40], maxZoom: 16 });
      enquadrado = chave;
    }
  }
  if (indice >= 0) posicionarReplay();
  mostrarLinhaDoTempo(r);
  // Preenche os horários de compartilhar sem apagar o que a pessoa já digitou
  const chaveViagem = r.dispositivo + '|' + r.dia;
  if (formViagem !== chaveViagem) {
    formViagem = chaveViagem;
    for (const id of ['viagem-de', 'viagem-ate']) { $(id).value = ''; delete $(id).dataset.editado; }
  }
  if (!vazio) {
    if (!$('viagem-de').dataset.editado) $('viagem-de').value = hora(r.inicio);
    if (!$('viagem-ate').dataset.editado) $('viagem-ate').value = hora(r.ultimo.ts);
  }
  // Só se cria (começa) uma viagem na própria conta — nem o administrador começa pela de outra pessoa
  const minhaConta = r.dispositivo === grupo.eu;
  $('criar-viagem').hidden = !minhaConta;
  $('viagem-so-propria').hidden = minhaConta;
  carregarViagens();
}

let trilhas = [];      // última lista recebida: a busca filtra sem baixar de novo
let trilhasDe = null;  // de quem é a lista
const aberto = new Map(); // meses abertos, porque a lista é redesenhada a cada atualização
let trilhaAberta;         // só uma por vez; undefined = ainda não escolheram (abre a que está ao vivo)
const dataDe = ts => new Date(ts * 1000).toLocaleDateString('pt-BR', { timeZone: grupo.fuso });
const semAcento = t => t.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();

function sanfona(chave, comecaAberta, titulo, conteudo) {
  const d = el('details', {}, el('summary', {}, titulo), conteudo);
  d.open = aberto.get(chave) ?? comecaAberta;
  d.addEventListener('toggle', () => aberto.set(chave, d.open));
  return d;
}

// Em andamento no topo; o resto por mês, da mais recente para a mais antiga
function desenharViagens() {
  const procura = semAcento($('busca-trilha').value.trim());
  const achadas = trilhas.filter(v => semAcento(`${v.nome} ${dataDe(v.inicio)}`).includes(procura))
    .sort((a, b) => b.inicio - a.inicio);
  const itens = achadas.filter(v => v.fim === null).map(cartaoViagem);
  const meses = new Map();
  for (const v of achadas.filter(v => v.fim !== null)) {
    const mes = new Date(v.inicio * 1000).toLocaleDateString('pt-BR', { timeZone: grupo.fuso, month: 'long', year: 'numeric' });
    meses.set(mes, [...(meses.get(mes) ?? []), v]);
  }
  [...meses].forEach(([mes, lista], i) => {
    // Sem somar os km do mês: trilhas com horários sobrepostos contariam a mesma distância duas vezes
    const titulo = `${mes[0].toUpperCase()}${mes.slice(1)} (${lista.length})`;
    const cartoes = el('ul', {}, ...lista.map(cartaoViagem));
    // Na busca os meses aparecem abertos, sem mudar o que a pessoa tinha deixado aberto
    itens.push(el('li', { class: 'mes' }, procura ? el('details', { open: '' }, el('summary', {}, titulo), cartoes)
      : sanfona(`${trilhasDe} ${mes}`, i === 0, titulo, cartoes)));
  });
  if (procura && !itens.length) itens.push(el('li', { class: 'suave' }, 'Nenhuma trilha encontrada.'));
  $('viagens').replaceChildren(...itens);
}

async function carregarViagens() {
  const de = selecionado;
  let dados;
  try {
    const r = await fetch(BASE + 'viagens.php?' + new URLSearchParams({ disp: de }));
    if (!r.ok) throw new Error('erro ' + r.status);
    dados = await r.json();
  } catch (e) {
    return;
  }
  if (de !== selecionado) return; // trocou de pessoa enquanto carregava
  if (trilhasDe !== de) { $('busca-trilha').value = ''; trilhaAberta = undefined; }
  trilhasDe = de;
  trilhas = dados.viagens;
  $('busca-trilha').hidden = trilhas.length < 4;
  desenharViagens();
}

function cartaoViagem(v) {
  const andamento = v.fim === null;
  const data = dataDe(v.inicio);
  // Se a trilha passou da meia-noite, o horário final leva o dia junto
  const ate = andamento ? '' : (dataDe(v.fim) === data ? '' : dataDe(v.fim) + ' ') + hora(v.fim);
  const info = el('span', { class: 'info' },
      el('strong', {}, v.nome || 'Sem nome', andamento ? el('span', { class: 'etiqueta-ao-vivo' }, ' ● ao vivo') : '',
      v.bloqueada ? el('span', { class: 'etiqueta-bloqueada' }, '🔒 bloqueada') : ''),
      el('small', {}, `${data} · ` + (andamento ? `começou às ${hora(v.inicio)}` : `${hora(v.inicio)} – ${ate}`) + ` · ${km(v.km)}`));
  const acoes = el('div', { class: 'acoes' });
  const detalhes = el('details', {}, el('summary', {}, info), acoes);
  detalhes.open = trilhaAberta === undefined ? andamento : trilhaAberta === v.id;
  // Abrir uma trilha encolhe a que estava aberta
  detalhes.addEventListener('toggle', () => {
    if (detalhes.open) {
      trilhaAberta = v.id;
      document.querySelectorAll('#viagens .trilha details[open]').forEach(o => { if (o !== detalhes) o.open = false; });
    } else if (trilhaAberta === v.id) {
      trilhaAberta = null;
    }
  });
  const li = el('li', { class: 'trilha' }, detalhes);
  const link = new URL(v.url, location.href).href;
  if (!v.bloqueada) {
    const abrir = el('a', { class: 'botao leve', href: link, target: '_blank', rel: 'noopener' }, 'Abrir');
    acoes.append(abrir);
    const mensagem = [v.nome || 'Trajeto', `Data: ${data}`,
      andamento ? `Distância até agora: ${km(v.km)} (ao vivo)` : `Distância: ${km(v.km)}`,
      `Ver no mapa: ${link}`].join('\n');
    const botao = (texto, href) => el('a', { class: 'botao', target: '_blank', rel: 'noopener', href }, texto);
    const whatsapp = 'https://wa.me/?text=' + encodeURIComponent(mensagem);
    if (matchMedia('(pointer: coarse)').matches) {
      // Celular: menu do próprio aparelho. Dentro do app, o link abaixo faz o app mostrar esse menu
      const compartilhar = botao('Compartilhar', whatsapp);
      compartilhar.addEventListener('click', e => {
        if (!navigator.share) return;
        e.preventDefault();
        navigator.share({ text: mensagem }).catch(() => {});
      });
      acoes.append(compartilhar);
    } else {
      // Computador: o Instagram não aceita texto pelo endereço, então copia para colar na conversa
      const instagram = botao('Instagram', 'https://www.instagram.com/direct/inbox/');
      instagram.title = 'Copia a mensagem e abre o Instagram: é só colar na conversa';
      instagram.addEventListener('click', () => {
        instagram.textContent = 'Copiado! Cole lá';
        const manual = () => prompt('Copie a mensagem:', mensagem);
        if (navigator.clipboard) navigator.clipboard.writeText(mensagem).catch(manual);
        else manual();
      });
      acoes.append(botao('WhatsApp', whatsapp), instagram);
    }
    const copiar = el('button', { class: 'botao leve', type: 'button' }, 'Copiar link');
    copiar.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(link);
        copiar.textContent = 'Copiado!';
        setTimeout(() => { copiar.textContent = 'Copiar link'; }, 2000);
      } catch (e) {
        prompt('Copie o link:', link);
      }
    });
    acoes.append(copiar);
  }
  if (selecionado !== grupo.eu) return li; // só o dono altera a própria trilha
  const renomear = el('button', { class: 'botao leve', type: 'button' }, 'Renomear');
  renomear.addEventListener('click', async () => {
    const novo = prompt('Novo nome da trilha:', v.nome)?.trim();
    if (!novo) return;
    const r = await fetch(BASE + 'viagens.php', { method: 'POST', headers: cabecalhosViagem(),
      body: new URLSearchParams({ acao: 'renomear', id: v.id, nome: novo, disp: selecionado }) });
    $('viagem-aviso').textContent = r.ok ? '' : 'Não foi possível renomear: ' + await r.text();
    $('viagem-aviso').hidden = r.ok;
    carregarViagens();
  });
  acoes.append(renomear);
  const trava = el('button', { class: 'botao leve', type: 'button' }, v.bloqueada ? 'Desbloquear' : 'Bloquear');
  trava.addEventListener('click', async () => {
    if (!v.bloqueada && !confirm('Bloquear o link desta trilha? Ninguém mais consegue abrir até você desbloquear.')) return;
    const r = await fetch(BASE + 'viagens.php', { method: 'POST', headers: cabecalhosViagem(),
      body: new URLSearchParams({ acao: v.bloqueada ? 'desbloquear' : 'bloquear', id: v.id, disp: selecionado }) });
    $('viagem-aviso').textContent = r.ok ? '' : 'Não foi possível: ' + await r.text();
    $('viagem-aviso').hidden = r.ok;
    carregarViagens();
  });
  acoes.append(trava);
  if (andamento) {
    const encerrar = el('button', { class: 'botao leve', type: 'button' }, 'Encerrar');
    encerrar.addEventListener('click', async () => {
      if (!confirm('Encerrar esta viagem agora?')) return;
      await fetch(BASE + 'viagens.php', { method: 'POST', headers: cabecalhosViagem(),
        body: new URLSearchParams({ acao: 'encerrar', id: v.id, disp: selecionado }) });
      carregarViagens();
    });
    acoes.append(encerrar);
  }
  const remover = el('button', { class: 'botao perigo', type: 'button' }, 'Remover');
  remover.addEventListener('click', async () => {
    const aviso = andamento
      ? 'Cancelar esta viagem (ela está em andamento)? Quem já tiver o link para de ver qualquer coisa.'
      : 'Remover este link? Quem já tiver aberto não vê mais nada.';
    if (!confirm(aviso)) return;
    await fetch(BASE + 'viagens.php', { method: 'POST', headers: cabecalhosViagem(),
      body: new URLSearchParams({ acao: 'excluir', id: v.id, disp: selecionado }) });
    carregarViagens();
  });
  acoes.append(remover);
  return li;
}
$('busca-trilha').addEventListener('input', desenharViagens);

$('form-comecar').addEventListener('submit', async e => {
  e.preventDefault();
  const aviso = $('viagem-aviso');
  aviso.hidden = true;
  try {
    const r = await fetch(BASE + 'viagens.php', { method: 'POST', headers: cabecalhosViagem(),
      body: new URLSearchParams({ acao: 'comecar', nome: $('comecar-nome').value, disp: selecionado }) });
    if (!r.ok) throw new Error((await r.text()) || ('erro ' + r.status));
    $('comecar-nome').value = '';
    carregarViagens();
  } catch (err) {
    aviso.textContent = 'Não foi possível começar: ' + err.message;
    aviso.hidden = false;
  }
});

function cabecalhosViagem() {
  return { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Rastreador': '1' };
}

$('form-viagem').addEventListener('submit', async e => {
  e.preventDefault();
  const aviso = $('viagem-aviso');
  aviso.hidden = true;
  try {
    const r = await fetch(BASE + 'viagens.php', { method: 'POST', headers: cabecalhosViagem(),
      body: new URLSearchParams({ acao: 'criar', dia: $('dia').value, de: $('viagem-de').value,
        ate: $('viagem-ate').value, nome: $('viagem-nome').value, disp: selecionado }) });
    if (!r.ok) throw new Error((await r.text()) || ('erro ' + r.status));
    $('viagem-nome').value = '';
    carregarViagens();
  } catch (err) {
    aviso.textContent = 'Não foi possível criar o link: ' + err.message;
    aviso.hidden = false;
  }
});

function mostrarLinhaDoTempo(r) {
  const nomes = { parada: 'Parada', percurso: 'Deslocamento', sem_sinal: 'Sem sinal' };
  $('linha').replaceChildren(...r.eventos.map(e => {
    const detalhe = e.tipo === 'percurso' ? km(e.km) : duracao(e.ate - e.de);
    const botao = el('button', { type: 'button', class: e.tipo },
      el('strong', {}, `${nomes[e.tipo]} · ${detalhe}`), el('small', {}, `${hora(e.de)} – ${hora(e.ate)}`));
    botao.addEventListener('click', () => {
      if (e.tipo === 'parada') return mapa.setView([e.lat, e.lon], 17);
      const trecho = pontos.filter(p => p[2] >= e.de && p[2] <= e.ate).map(p => [p[0], p[1]]);
      if (trecho.length) mapa.fitBounds(L.latLngBounds(trecho), { padding: [40, 60], maxZoom: 17 });
    });
    return el('li', {}, botao);
  }));
}

function mostrarSemana(dias) {
  const L_ = 320, A = 130, base = 108, passo = L_ / dias.length;
  const maior = Math.max(...dias.map(d => d.km), 1);
  const grafico = svg('svg', { viewBox: `0 0 ${L_} ${A}`, role: 'group', 'aria-label': 'Quilômetros por dia' });
  grafico.append(svg('line', { x1: 0, x2: L_, y1: base, y2: base, class: 'base' }));
  dias.forEach((d, i) => {
    const sel = d.dia === $('dia').value;
    const g = svg('g', { tabindex: 0, role: 'button', class: sel ? 'sel' : '', 'aria-label': `${diaCurto(d.dia)}: ${km(d.km)}` });
    const x = i * passo + passo / 2 - 12;
    const h = d.km ? Math.max(4, d.km / maior * 82) : 0;
    const r = Math.min(4, h);
    const titulo = svg('title');
    titulo.textContent = `${diaCurto(d.dia)}: ${km(d.km)}`;
    g.append(titulo, svg('rect', { x: i * passo + 1, y: 0, width: passo - 2, height: A, class: 'alvo' }));
    if (h) g.append(svg('path', { class: 'barra', d: `M${x} ${base}v${r - h}q0 ${-r} ${r} ${-r}h${24 - 2 * r}q${r} 0 ${r} ${r}v${h - r}z` }));
    // Rotula só o dia escolhido e o maior
    if (sel || (d.km === maior && d.km)) {
      const v = svg('text', { x: x + 12, y: base - h - 6, 'text-anchor': 'middle', class: 'valor' });
      v.textContent = d.km.toLocaleString('pt-BR', { maximumFractionDigits: 1 });
      g.append(v);
    }
    const t = svg('text', { x: x + 12, y: A - 6, 'text-anchor': 'middle' });
    t.textContent = diaCurto(d.dia);
    g.append(t);
    const abrir = () => { pararRepeticao(); $('dia').value = d.dia; enquadrado = ''; carregar(); };
    g.addEventListener('click', abrir);
    g.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); abrir(); } });
    grafico.append(g);
  });
  $('semana').replaceChildren(grafico);
  $('tabela').replaceChildren(...dias.map(d => el('tr', {}, el('td', {}, diaCurto(d.dia)), el('td', {}, km(d.km)))));
}

async function carregar() {
  const meu = ++pedido;
  try {
    const g = await buscar({ ver: 'pessoas' });
    if (meu !== pedido) return;
    grupo = g;
    // Administrador com mais gente começa na visão geral; os demais, na própria rota
    if (!g.admin || g.pessoas.length === 1) selecionado = g.pessoas[0].login;
    mostrarPessoas();
    if (selecionado === null) return mostrarTodos();
    const q = { dia: $('dia').value, disp: selecionado };
    // O recorte vale só para a pessoa e o dia em que foi pedido; trocou, volta ao dia inteiro
    if (trecho && trechoDe !== q.disp + '|' + q.dia) limparFiltro();
    const filtro = trecho ? Object.fromEntries(Object.entries(trecho).filter(([, v]) => v)) : {};
    const [rota, semana] = await Promise.all([buscar({ ...q, ...filtro }), buscar({ ...q, ver: 'semana' })]);
    if (meu !== pedido) return;
    mostrarDia(rota);
    mostrarSemana(semana.dias);
  } catch (e) {
    if (meu !== pedido) return;
    $('detalhe').hidden = false;
    $('aviso').textContent = 'Não foi possível carregar (' + e.message + ').';
  }
}

function posicionarReplay() {
  const p = pontos[Number($('tempo').value)];
  if (!p) return;
  $('momento').textContent = hora(p[2]);
  marcaReplay ??= marca(p[0], p[1], '●', 'replay', 22).addTo(camada);
  marcaReplay.setLatLng([p[0], p[1]]);
}
function pararRepeticao() {
  clearInterval(animacao);
  animacao = null;
  $('tocar').textContent = '▶';
}
$('tocar').addEventListener('click', () => {
  if (animacao) return pararRepeticao();
  if (Number($('tempo').value) >= pontos.length - 1) $('tempo').value = 0;
  $('tocar').textContent = '⏸';
  const salto = Math.max(1, Math.round(pontos.length / 200)); // um dia inteiro em cerca de 20 s
  animacao = setInterval(() => {
    $('tempo').value = Number($('tempo').value) + salto;
    posicionarReplay();
    if (Number($('tempo').value) >= pontos.length - 1) pararRepeticao();
  }, 100);
});
$('tempo').addEventListener('input', () => { pararRepeticao(); posicionarReplay(); });

function mudarDia(dias) {
  const d = new Date($('dia').value + 'T12:00:00Z');
  d.setUTCDate(d.getUTCDate() + dias);
  $('dia').value = d.toISOString().slice(0, 10);
  pararRepeticao();
  enquadrado = '';
  carregar();
}
$('atualizar').addEventListener('click', async () => {
  const b = $('atualizar');
  b.disabled = true;
  b.textContent = 'Atualizando…';
  await carregar();
  b.textContent = '✓ Atualizado';
  setTimeout(() => { b.textContent = '↻ Atualizar'; b.disabled = false; }, 1500);
});
function limparFiltro() {
  trecho = null;
  $('filtro-de').value = '';
  $('filtro-ate').value = '';
}
async function aplicarFiltro(novo) {
  trecho = novo;
  trechoDe = selecionado + '|' + $('dia').value;
  enquadrado = '';
  pararRepeticao();
  await carregar();
  // No celular o mapa fica acima do botão: sem subir até ele, parece que nada aconteceu
  if (trecho && ultimaRota?.ultimo) $('mapa').scrollIntoView({ behavior: 'smooth', block: 'start' });
}
$('form-filtro').addEventListener('submit', e => {
  e.preventDefault();
  const de = $('filtro-de').value, ate = $('filtro-ate').value;
  if (de && ate && ate < de) {
    $('aviso').textContent = 'O horário final deve ser depois do inicial.';
    return;
  }
  if (!de && !ate) {
    $('aviso').textContent = 'Preencha a hora e os minutos em De ou em Até.';
    return;
  }
  aplicarFiltro({ de, ate });
});
$('filtro-limpar').addEventListener('click', () => { limparFiltro(); aplicarFiltro(null); });
for (const id of ['viagem-de', 'viagem-ate']) $(id).addEventListener('input', () => { $(id).dataset.editado = '1'; });
$('antes').addEventListener('click', () => mudarDia(-1));
$('depois').addEventListener('click', () => mudarDia(1));
$('dia').addEventListener('change', () => { if ($('dia').value) mudarDia(0); });
$('todos').addEventListener('click', () => escolher(null));
setInterval(() => { if ($('dia').value === $('dia').dataset.hoje && !document.hidden && !animacao) carregar(); }, 30000);
carregar();
