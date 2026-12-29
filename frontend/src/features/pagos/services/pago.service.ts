import { api } from "@/lib/api"

const ruta = (numero: string) => `/api/envios/${encodeURIComponent(numero)}`

export const iniciarPago = (numero: string) => api<{ url: string }>(`${ruta(numero)}/pago`, { metodo: "POST" })

export const registrarCobro = (numero: string, datos: FormData) => api(`${ruta(numero)}/cobro`, { metodo: "POST", datos })
