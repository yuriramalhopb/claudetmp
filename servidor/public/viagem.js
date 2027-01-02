const $ = id => document.getElementById(id);
const script = document.currentScript;
const token = script.dataset.token;
const fuso = script.dataset.fuso;

const mapa = L.map('mapa');
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '© OpenStreetMap', referrerPolicy: 'strict-origin-when-cross-origin'
}).addTo(mapa);
const camada = L.layerGroup().addTo(mapa);

// Abre o Google Maps bem naquele ponto; se houver Street View ali perto, ele já mostra a imagem
function linkMaps(lat, lon) {
  return `https://www.google.com/maps/@?api=1&map_action=pano&viewpoint=${lat},${lon}`;
}
function conteudoPonto(titulo, lat, lon) {
  const span = document.createElement('span');
  span.append(titulo, document.createElement('br'));
  const a = document.createElement('a');
  a.href = linkMaps(lat, lon);
  a.target = '_blank';
  a.rel = 'noopener';
  a.textContent = 'Ver a imagem do local ↗';
  span.append(a);
  return span;
}
const km = v => v.toLocaleString('pt-BR', { maximumFractionDigits: 1 }) + ' km';
const hora = ts => new Date(ts * 1000).toLocaleTimeString('pt-BR', { timeZone: fuso, hour: '2-digit', minute: '2-digit' });
function duracao(s) {
  const min = Math.round(s / 60);
  return min < 60 ? `${min} min` : `${Math.floor(min / 60)} h ${String(min % 60).padStart(2, '0')}`;
}

async function carregar() {
  let r;
  try {
    const resposta = await fetch(location.pathname + '?t=' + encodeURIComponent(token) + '&formato=json');
    if (resposta.status === 403 || resposta.status === 404) {
      // Bloqueado ou removido: tira o trajeto da tela de quem já estava olhando
      limpar();
      for (const id of ['n-km', 'n-movimento', 'n-parado', 'n-media', 'n-max']) $(id).textContent = '–';
      $('aviso').textContent = await resposta.text();
      if (aoVivo) agendar(); // se o dono desbloquear, o mapa volta
      return;
    }
    if (!resposta.ok) throw new Error('erro ' + resposta.status);
    r = await resposta.json();
  } catch (e) {
    $('aviso').textContent = 'Não foi possível carregar (' + e.message + ').';
    if (aoVivo) agendar(); // falha passageira não pode parar o acompanhamento
    return;
  }
  aoVivo = r.andamento;
  if (!r.ultimo) {
    $('aviso').textContent = aoVivo ? 'Aguardando os primeiros pontos…' : 'Sem dados nesse período.';
    mapa.setView([-15.8, -47.9], 4);
    if (aoVivo) agendar();
    return;
  }
  $('aviso').textContent = `Das ${hora(r.inicio)} às ${hora(r.ultimo.ts)}`;
  $('n-km').textContent = km(r.km);
  $('n-movimento').textContent = duracao(r.movimento_s);
  $('n-parado').textContent = duracao(r.parado_s);
  $('n-media').textContent = r.vel_media === null ? '–' : r.vel_media + ' km/h';
  $('n-max').textContent = r.vel_max === null ? '–' : r.vel_max + ' km/h';

  limpar();
  r.trechos.forEach(t => L.polyline(t.map(p => [p[0], p[1]]), { color: '#2a78d6', weight: 5, interactive: false }).addTo(camada));
  r.paradas.forEach(p => L.circleMarker([p.lat, p.lon], { radius: 8, color: '#fff', weight: 2, fillColor: '#eb6834', fillOpacity: 1 })
    .bindPopup(conteudoPonto(`Parado das ${hora(p.de)} às ${hora(p.ate)}`, p.lat, p.lon)).addTo(camada));
  const primeiro = r.trechos[0]?.[0];
  if (primeiro) {
    L.circleMarker([primeiro[0], primeiro[1]], { radius: 8, color: '#fff', weight: 2, fillColor: '#0ca30c', fillOpacity: 1 })
      .bindPopup(conteudoPonto('Início ' + hora(r.inicio), primeiro[0], primeiro[1])).addTo(camada);
  }
  L.circleMarker([r.ultimo.lat, r.ultimo.lon], { radius: 9, color: '#fff', weight: 2, fillColor: '#2a78d6', fillOpacity: 1 })
    .bindPopup(conteudoPonto((r.andamento ? 'Posição agora: ' : 'Última posição: ') + hora(r.ultimo.ts), r.ultimo.lat, r.ultimo.lon)).addTo(camada);
  // Enquadra de novo só na primeira vez — depois, se estiver ao vivo, não briga com o zoom de quem está olhando
  if (!primeiroCarregamento) {
    // Inclui a última posição: com um ponto só ainda não há linha para enquadrar
    const cantos = r.trechos.flat().map(p => [p[0], p[1]]).concat([[r.ultimo.lat, r.ultimo.lon]]);
    mapa.fitBounds(cantos, { padding: [30, 30], maxZoom: 16 });
  }
  primeiroCarregamento = true;
  if (aoVivo) agendar();
}

function agendar() {
  clearTimeout(atualizacao);
  atualizacao = setTimeout(carregar, 15000); // viagem ao vivo: atualiza a cada 15 s
}

function limpar() {
  camada.clearLayers();
}

let primeiroCarregamento = false;
let atualizacao = null;
let aoVivo = false;
carregar();
