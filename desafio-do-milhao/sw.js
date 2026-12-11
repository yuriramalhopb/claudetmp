// Service worker: guarda tudo no celular para o jogo abrir sem internet.
// Estratégia: responde do cache na hora e atualiza em segundo plano.
// Mudou algum arquivo? Troque o número da versão abaixo.
const VERSAO = 'dm-v7';
const ARQUIVOS = [
  './', 'index.html', 'style.css', 'app.js', 'perguntas.json',
  'manifest.json', 'icon.svg', 'icon-192.png', 'icon-512.png'
];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(VERSAO).then((c) => c.addAll(ARQUIVOS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((ks) => Promise.all(ks.filter((k) => k !== VERSAO).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  if (e.request.method !== 'GET') return;
  e.respondWith(
    caches.open(VERSAO).then(async (c) => {
      const guardado = await c.match(e.request, { ignoreSearch: true });
      const rede = fetch(e.request)
        .then((r) => { if (r && r.ok) c.put(e.request, r.clone()); return r; })
        .catch(() => null);
      return guardado || (await rede) || c.match('index.html');
    })
  );
});
