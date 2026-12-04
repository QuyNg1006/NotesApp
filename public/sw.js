const CACHE = 'notes-shell-v5';
const STATIC = ['/offline.html','/quy-preferences.js','/hung-notes.js','/manifest.webmanifest','/notes-icon.svg'];
self.addEventListener('install', e => e.waitUntil(caches.open(CACHE).then(c => c.addAll(STATIC)).then(()=>self.skipWaiting())));
self.addEventListener('activate', e => e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k.startsWith('notes-shell-')&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('message', e => {
    if(e.data?.type !== 'assets') return;
    const urls = [...new Set(e.data.urls)].filter(u=>{try {const x=new URL(u,self.location.origin);return x.origin===self.location.origin && /^\/build\/assets\/[\w.-]+\.css$/.test(x.pathname);}catch{return false;}});
    e.waitUntil(caches.open(CACHE).then(async c=>{for(const u of urls) await c.add(u);}));
});
self.addEventListener('fetch', e=>{
    const r=e.request, u=new URL(r.url);
    if(r.method!=='GET'||u.origin!==self.location.origin) return;
    if(r.mode==='navigate' && u.pathname==='/') {
        e.respondWith(fetch(r).catch(async()=>{
            const c=await caches.open(CACHE), res=await c.match('/offline.html');
            const css=(await c.keys()).map(k=>new URL(k.url).pathname).filter(p=>/^\/build\/assets\/[\w.-]+\.css$/.test(p));
            const html=(await res.text()).replace('<!--ASSETS-->',css.map(p=>`<link rel="stylesheet" href="${p}">`).join(''));
            return new Response(html,{headers:{'Content-Type':'text/html; charset=utf-8','Cache-Control':'no-store'}});
        }));return;
    }
    if(STATIC.includes(u.pathname)||/^\/build\/assets\/[\w.-]+\.(css|js|woff2?)$/.test(u.pathname)) {
        e.respondWith(caches.open(CACHE).then(async c=>{const hit=await c.match(r);if(hit)return hit;const res=await fetch(r);if(res.ok)await c.put(r,res.clone());return res;}));
    }
});
