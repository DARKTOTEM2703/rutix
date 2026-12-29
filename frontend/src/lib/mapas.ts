/** En el navegador del celular Google Maps admite tres paradas intermedias más el destino. */
export const PARADAS_MAXIMAS = 4
const LARGO_MAXIMO = 2048

/** Enlace a Google Maps desde la ubicación actual. No usa clave ni genera cobros. */
export function enlaceRuta(direcciones: string[]): string {
  const paradas = direcciones.slice(0, PARADAS_MAXIMAS)
  const q = new URLSearchParams({ api: "1", travelmode: "driving", destination: paradas.at(-1) ?? "" })
  if (paradas.length > 1) q.set("waypoints", paradas.slice(0, -1).join("|"))
  const url = `https://www.google.com/maps/dir/?${q}`
  // Con direcciones muy largas se quitan paradas hasta que el enlace sea válido.
  return url.length > LARGO_MAXIMO && paradas.length > 1 ? enlaceRuta(paradas.slice(0, -1)) : url
}
