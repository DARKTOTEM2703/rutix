const CLAVE = "rutix:ruta"

type Parada = { numero: string; destino: string; nombre: string; telefono: string }

/** Copia mínima para consultarla sin conexión en `public/sin-conexion.html`. */
export function guardarRuta(paradas: Parada[]) {
  try { localStorage.setItem(CLAVE, JSON.stringify({ fecha: new Date().toISOString(), paradas })) } catch { /* almacenamiento bloqueado */ }
}

export function borrarRuta() {
  try { localStorage.removeItem(CLAVE) } catch { /* almacenamiento bloqueado */ }
}
