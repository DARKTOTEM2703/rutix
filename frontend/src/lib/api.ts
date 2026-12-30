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

const mensajes: Record<number, string> = {
  401: "Tu sesión venció. Entra de nuevo.",
  403: "No tienes permiso para hacer esto.",
  404: "No encontramos lo que buscas.",
  413: "El archivo es demasiado grande.",
  419: "La sesión venció. Recarga la página.",
  429: "Demasiados intentos seguidos. Espera un minuto.",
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
    // 404 y 422 traen mensajes nuestros. En los demás el servidor responde en inglés o con detalles internos.
    const propio = (r.status === 404 || r.status === 422 || json?.errors) && json?.message
    throw new ErrorApi(r.status, propio || (mensajes[r.status] ?? "No se pudo completar la operación."), json?.errors)
  }
  return json as T
}

export type Pagina<T> = { data: T[]; meta: { current_page: number; last_page: number; total: number } }
