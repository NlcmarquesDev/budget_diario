/* Service worker: guarda os ficheiros estáticos e mostra as notificações. */
const CACHE = 'budget-diario-v1';
const ESTATICOS = ['assets/app.css?v=1', 'assets/app.js?v=1', 'icons/icon-192.png', 'manifest.webmanifest'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(ESTATICOS)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== location.origin) return;

  // Ficheiros estáticos: primeiro a cache.
  if (url.pathname.includes('/assets/') || url.pathname.includes('/icons/')) {
    e.respondWith(caches.match(req).then((r) => r || fetch(req)));
    return;
  }
  // Páginas: sempre do servidor (os dados têm de estar atualizados). Sem rede, mostra um aviso.
  if (req.mode === 'navigate') {
    e.respondWith(
      fetch(req).catch(() => new Response(
        '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' +
        '<body style="font-family:system-ui;padding:40px 24px;text-align:center;color:#0F172A">' +
        '<h1 style="font-size:22px">Sem ligação</h1><p style="color:#475569">Liga-te à internet para veres e registares os teus gastos.</p>' +
        '<p><a href="./" style="color:#0F172A;font-weight:600">Tentar outra vez</a></p></body>',
        { headers: { 'Content-Type': 'text/html; charset=utf-8' } }
      ))
    );
  }
});

self.addEventListener('push', (e) => {
  let d = { title: 'Budget Diário', body: 'Já registaste o gasto de hoje?', url: './?p=editar' };
  try { d = Object.assign(d, e.data ? e.data.json() : {}); } catch (err) {}
  e.waitUntil(self.registration.showNotification(d.title, {
    body: d.body,
    icon: 'icons/icon-192.png',
    badge: 'icons/badge-96.png',
    tag: 'lembrete-diario',
    data: { url: d.url }
  }));
});

self.addEventListener('notificationclick', (e) => {
  e.notification.close();
  const alvo = new URL((e.notification.data && e.notification.data.url) || './', self.registration.scope).href;
  e.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((lista) => {
      for (const c of lista) {
        if ('focus' in c) { c.navigate(alvo); return c.focus(); }
      }
      return self.clients.openWindow(alvo);
    })
  );
});
