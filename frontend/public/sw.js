// Solo guarda la página sin conexión. Nada de la API ni de las pantallas: llevan datos personales.
const CACHE = "rutix-v2"
const SIN_CONEXION = ["/sin-conexion.html", "/sin-conexion.js", "/sin-conexion.css"]

self.addEventListener("install", (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SIN_CONEXION)).then(() => self.skipWaiting()))
})

self.addEventListener("activate", (e) => {
  e.waitUntil(caches.keys()
    .then((claves) => Promise.all(claves.filter((k) => k !== CACHE).map((k) => caches.delete(k))))
    .then(() => self.clients.claim()))
})

self.addEventListener("fetch", (e) => {
  const { pathname, origin } = new URL(e.request.url)
  if (origin !== location.origin) return
  if (e.request.mode === "navigate" && !pathname.startsWith("/api/")) {
    e.respondWith(fetch(e.request).catch(() => caches.match("/sin-conexion.html")))
  } else if (SIN_CONEXION.includes(pathname)) {
    e.respondWith(fetch(e.request).catch(() => caches.match(pathname)))
  }
})
