// Makes the office installable and quick to open. Your records are never stored on the device: only design files are.
const CACHE = 'office-1';
const assets = new URL('../assets/', self.location).pathname;
self.addEventListener('install', (e) => { e.waitUntil(caches.open(CACHE).then((c) => c.addAll(['offline.html']))); self.skipWaiting(); });
self.addEventListener('activate', (e) => e.waitUntil(caches.keys().then((k) => Promise.all(k.filter((x) => x.startsWith('office-') && x !== CACHE).map((x) => caches.delete(x)))).then(() => self.clients.claim())));
const keep = async (req, res) => {
  if (!res.ok || res.type !== 'basic') return;
  const c = await caches.open(CACHE), path = new URL(req.url).pathname;
  for (const k of await c.keys()) if (new URL(k.url).pathname === path && k.url !== req.url) await c.delete(k);
  await c.put(req, res);
};
self.addEventListener('fetch', (e) => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (r.mode === 'navigate') { if (u.pathname.startsWith(new URL('./', self.location).pathname)) e.respondWith(fetch(r).catch(() => caches.match('offline.html'))); }
  else if (u.pathname.startsWith(assets)) e.respondWith(caches.open(CACHE).then((c) => c.match(r)).then((hit) => {
    const net = fetch(r).then((res) => { const copy = res.clone(); e.waitUntil(keep(r, copy)); return res; });
    if (hit) { e.waitUntil(net.catch(() => {})); return hit; }
    return net;
  }));
});
