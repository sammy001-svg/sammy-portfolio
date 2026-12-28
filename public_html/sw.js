// Keeps the website usable on a weak connection. Only the public pages, their images and design files are stored.
const CACHE = 'site-1';
const base = new URL('./', self.location).pathname;
self.addEventListener('install', (e) => { e.waitUntil(caches.open(CACHE).then((c) => c.addAll(['offline.html']))); self.skipWaiting(); });
self.addEventListener('activate', (e) => e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((x) => x.startsWith('site-') && x !== CACHE).map((x) => caches.delete(x)))).then(() => self.clients.claim())));
const keep = async (req, res) => {
  if (!res.ok || res.redirected || res.type !== 'basic') return;
  const c = await caches.open(CACHE), path = new URL(req.url).pathname;
  if (!path.endsWith('.php')) for (const k of await c.keys()) if (new URL(k.url).pathname === path && k.url !== req.url) await c.delete(k); // drop older versions
  await c.put(req, res);
};
self.addEventListener('fetch', (e) => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin || !u.pathname.startsWith(base)) return;
  const path = u.pathname.slice(base.length);
  if (r.mode === 'navigate') {
    if (!/^(|index\.php|(post|service|product|project)\.php|(links|cards|site-map|services|products)(\.php)?|(card|blog|service|product|project)-[a-z0-9-]+)$/.test(path)) return;
    e.respondWith(fetch(r).then((res) => { if (!u.searchParams.has('sent')) e.waitUntil(keep(r, res.clone())); return res; })
      .catch(async () => (await caches.match(r, { ignoreSearch: path === '' })) || caches.match('offline.html')));
  } else if (path.startsWith('assets/') || path.startsWith('uploads/')) {
    e.respondWith(caches.open(CACHE).then((c) => c.match(r)).then((hit) => {
      const net = fetch(r).then((res) => { const copy = res.clone(); e.waitUntil(keep(r, copy)); return res; });
      if (hit) { e.waitUntil(net.catch(() => {})); return hit; }
      return net;
    }));
  }
});
