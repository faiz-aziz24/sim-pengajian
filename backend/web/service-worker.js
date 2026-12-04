/* PWA helper — never caches authenticated HTML, JSON, QR or user personal data. */
const CACHE='sim-pengajian-static-v14.2';const ASSETS=['/css/app.css','/js/app.js','/js/presensi-offline.js','/offline.html'];
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(ASSETS)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{
  const url=new URL(e.request.url);
  if(e.request.method!=='GET'||url.origin!==location.origin||!ASSETS.includes(url.pathname))return;
  const cachedAsset = () => caches.match(url.pathname, {cacheName: CACHE});
  e.respondWith(url.search
    ? fetch(e.request).catch(cachedAsset)
    : cachedAsset().then(cached => cached || fetch(e.request)));
});
