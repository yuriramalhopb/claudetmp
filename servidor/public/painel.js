const $ = id => document.getElementById(id);
const mapa = L.map('mapa').setView([-15.8, -47.9], 4);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
  maxZoom: 19, attribution: '© OpenStreetMap', referrerPolicy: 'strict-origin-when-cross-origin'
}).addTo(mapa);
const camada = L.layerGroup().addTo(mapa);
let enquadrado = '';

async function carregar() {
  const q = new URLSearchParams({ dia: $('dia').value });
  if ($('disp').value) q.set('disp', $('disp').value);
  let r;
  try {
    const resposta = await fetch('api.php?' + q);
    if (!resposta.ok) throw new Error(resposta.status);
    r = await resposta.json();
  } catch (e) {
    $('resumo').textContent = 'Não foi possível carregar (' + e.message + ').';
    return;
  }
  // Se o usuário trocou o dia enquanto carregava, descarta a resposta antiga
  if (r.dia !== $('dia').value || ($('disp').value && r.dispositivo !== $('disp').value)) return;

  // Só o administrador recebe a lista; recria apenas se mudou, para não fechar o menu aberto
  const lista = JSON.stringify(r.pessoas);
  if (r.pessoas.length > 1 && $('disp').dataset.lista !== lista) {
    $('disp').dataset.lista = lista;
    $('disp').hidden = false;
    $('disp').replaceChildren(...r.pessoas.map(x => new Option(x.nome, x.login, false, x.login === r.dispositivo)));
  }
  $('gpx').href = 'api.php?' + new URLSearchParams({ dia: r.dia, disp: r.dispositivo, formato: 'gpx' });

  const hora = ts => new Date(ts * 1000).toLocaleTimeString('pt-BR', { timeZone: r.fuso, hour: '2-digit', minute: '2-digit' });
  camada.clearLayers();
  if (!r.ultimo) {
    $('resumo').textContent = 'Sem dados neste dia.';
    return;
  }
  const linhas = r.trechos.map(t => L.polyline(t, { color: '#d9480f', weight: 4 }).addTo(camada));
  r.paradas.forEach(p => L.circleMarker([p.lat, p.lon], { radius: 6, color: '#1c7ed6' })
    .bindPopup(`Parado das ${hora(p.de)} às ${hora(p.ate)}`).addTo(camada));
  const atual = L.circleMarker([r.ultimo.lat, r.ultimo.lon], { radius: 9, color: '#2b8a3e', fillOpacity: 0.9 })
    .bindPopup('Última posição: ' + hora(r.ultimo.ts)).addTo(camada);

  const km = r.km.toLocaleString('pt-BR');
  const bateria = r.ultimo.bateria === null ? '' : ` · bateria ${r.ultimo.bateria}%`;
  $('resumo').textContent = `${km} km · ${r.paradas.length} parada(s) · ${hora(r.inicio)}–${hora(r.ultimo.ts)}${bateria}`;

  // Enquadra só ao abrir ou trocar de dia, para não desfazer o zoom do usuário
  const chave = r.dia + r.dispositivo;
  if (enquadrado !== chave) {
    const area = L.featureGroup([...linhas, atual]).getBounds();
    mapa.fitBounds(area, { padding: [30, 30], maxZoom: 16 });
    enquadrado = chave;
  }
}

$('dia').addEventListener('change', carregar);
$('disp').addEventListener('change', carregar);
setInterval(() => { if ($('dia').value === $('dia').dataset.hoje && !document.hidden) carregar(); }, 30000);
carregar();
