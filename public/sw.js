// Mostra a página "Sem internet" quando não há sinal. Servido por OfflineController::sw,
// que acrescenta VERSAO e BASE no começo. Nenhuma tela com dados fica guardada aqui.
const CACHE = 'nucleos-' + VERSAO;
const PAGINA = BASE + '/sem-internet';
const ARQUIVOS = [PAGINA, ...['css/main.css', 'js/offline.js', 'icones.svg', 'favicon.svg', 'fonts/public-sans-latin-wght-normal.woff2'].map(a => BASE + '/public/assets/' + a)];

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(ARQUIVOS.map(u => new Request(u, { cache: 'reload' })))).then(() => self.skipWaiting()));
});
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k.startsWith('nucleos-') && k !== CACHE).map(k => caches.delete(k)))).then(() => self.clients.claim()));
});

const guardado = req => caches.match(req, { ignoreSearch: true });

self.addEventListener('fetch', e => {
  const req = e.request, url = new URL(req.url);
  if (req.method !== 'GET' || url.origin !== location.origin) return;

  if (req.mode === 'navigate') {
    const rede = fetch(req).catch(() => guardado(PAGINA));
    // Sinal fraco: quem dá aula não fica olhando tela em branco.
    e.respondWith(url.pathname.startsWith(BASE + '/professor/')
      ? Promise.race([rede, new Promise(ok => setTimeout(ok, 12000)).then(() => guardado(PAGINA)).then(p => p || rede)])
      : rede);
    return;
  }
  if (ARQUIVOS.includes(url.pathname)) e.respondWith(fetch(req).catch(() => guardado(req)));
});
