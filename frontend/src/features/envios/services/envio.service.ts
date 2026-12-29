import { api } from "@/lib/api"

import type { Cotizacion, Envio, Rastreo } from "../types"

/** Ruta de un envío en la API; también es su clave de caché en SWR. */
export const rutaEnvio = (numero: string) => `/api/envios/${encodeURIComponent(numero)}`

export const cotizarEnvio = (datos: FormData) => api<Cotizacion>("/api/envios/cotizar", { metodo: "POST", datos })

export const crearEnvio = (datos: FormData) => api<{ data: Envio }>("/api/envios", { metodo: "POST", datos })

export const rastrearEnvio = (numero: string) => api<Rastreo>(`/api/rastreo/${encodeURIComponent(numero)}`)
