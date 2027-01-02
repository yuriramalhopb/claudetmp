// Mapas de percurso (Leaflet + OpenStreetMap). Os dados vêm de data-track / data-tracks (JSON do servidor).
(() => {
  'use strict';
  const el = document.querySelector('[data-track], [data-tracks]');
  if (!el || typeof L === 'undefined') return;
  let tracks;
  try {
    tracks = el.dataset.tracks ? JSON.parse(el.dataset.tracks) : [{ points: JSON.parse(el.dataset.track) }];
  } catch (_) { return; }
  const clean = (pts) => (Array.isArray(pts) ? pts : [])
    .filter((p) => Array.isArray(p) && Number.isFinite(p[0]) && Number.isFinite(p[1])).map((p) => [p[0], p[1]]);
  tracks = tracks.map((t) => ({ ...t, latlngs: clean(t.points) })).filter((t) => t.latlngs.length > 1);
  if (!tracks.length) return;

  const map = L.map(el, { scrollWheelZoom: false, tap: true });
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 18,
    attribution: '&copy; colaboradores do <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>',
  }).addTo(map);
  const accent = getComputedStyle(document.documentElement).getPropertyValue('--primary').trim() || '#ff7a1a';
  const galera = '#2563eb';
  const dot = (ll, color, label) => L.circleMarker(ll, { radius: 8, color: '#fff', weight: 2, fillColor: color, fillOpacity: 1 }).addTo(map).bindTooltip(document.createTextNode(label));
  const lines = tracks.map((t) => {
    // trilhas da galera aparecem em outra cor e tracejadas
    const color = t.kind === 'galera' ? galera : accent;
    const line = L.polyline(t.latlngs, { color, weight: 4, opacity: 0.9, dashArray: t.kind === 'galera' ? '10 7' : null }).addTo(map);
    if (t.title) {
      line.bindTooltip(document.createTextNode(t.title), { sticky: true });
      dot(t.latlngs[0], color, t.title);
    } else {
      dot(t.latlngs[0], '#46a758', 'Largada');
      dot(t.latlngs[t.latlngs.length - 1], '#e5484d', 'Chegada');
    }
    return line;
  });
  map.fitBounds(L.featureGroup(lines).getBounds(), { padding: [20, 20] });
  document.querySelectorAll('[data-focus]').forEach((btn) => btn.addEventListener('click', () => {
    const line = lines[Number(btn.dataset.focus)];
    if (!line) return;
    lines.forEach((l) => l.setStyle({ weight: l === line ? 7 : 3, opacity: l === line ? 1 : 0.35 }));
    line.bringToFront();
    map.fitBounds(line.getBounds(), { padding: [30, 30] });
    el.scrollIntoView({ block: 'center' });
  }));
  // habilita zoom com scroll só depois de clicar no mapa (não atrapalha a rolagem da página)
  map.once('click', () => map.scrollWheelZoom.enable());
})();
