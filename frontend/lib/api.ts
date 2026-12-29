export class ErrorApi extends Error {
  constructor(
    public readonly estado: number,
    mensaje: string,
    public readonly campos: Record<string, string[]> = {},
  ) {
    super(mensaje)
  }
}

function tokenCsrf(): string | null {
  const par = document.cookie.split("; ").find((c) => c.startsWith("XSRF-TOKEN="))
  return par ? decodeURIComponent(par.slice("XSRF-TOKEN=".length)) : null
}

type Opciones = { metodo?: "GET" | "POST" | "PUT" | "DELETE"; datos?: FormData | Record<string, unknown> }

export async function api<T = void>(ruta: string, { metodo = "GET", datos }: Opciones = {}): Promise<T> {
  const cabeceras: Record<string, string> = { Accept: "application/json" }

  if (metodo !== "GET") {
    if (!tokenCsrf()) await fetch("/api/sesion", { headers: cabeceras })
    const token = tokenCsrf()
    if (token) cabeceras["X-XSRF-TOKEN"] = token
  }

  let cuerpo: BodyInit | undefined
  if (datos instanceof FormData) cuerpo = datos
  else if (datos) {
    cuerpo = JSON.stringify(datos)
    cabeceras["Content-Type"] = "application/json"
  }

  let r: Response
  try {
    r = await fetch(ruta, { method: metodo, headers: cabeceras, body: cuerpo })
  } catch {
    throw new ErrorApi(0, "No hay conexión con el servidor. Intenta de nuevo.")
  }

  const json = r.headers.get("content-type")?.includes("json") ? await r.json() : null
  if (!r.ok) {
    const respaldo = r.status === 419 ? "La sesión venció. Recarga la página." : "No se pudo completar la operación."
    // Los errores 5xx pueden traer detalles internos: no se muestran.
    throw new ErrorApi(r.status, r.status < 500 && json?.message ? json.message : respaldo, json?.errors)
  }
  return json as T
}

export const pesos = (centavos: number) =>
  new Intl.NumberFormat("es-MX", { style: "currency", currency: "MXN" }).format(centavos / 100)

export const fechaHora = (iso: string) =>
  new Intl.DateTimeFormat("es-MX", { dateStyle: "medium", timeStyle: "short", timeZone: "America/Mexico_City" }).format(new Date(iso))
