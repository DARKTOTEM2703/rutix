import { rutaEnvio } from "@/features/envios/services/envio.service"
import { api } from "@/lib/api"

export const iniciarPago = (numero: string) => api<{ url: string }>(`${rutaEnvio(numero)}/pago`, { metodo: "POST" })

export const registrarCobro = (numero: string, datos: FormData) => api(`${rutaEnvio(numero)}/cobro`, { metodo: "POST", datos })

/** Al volver de la página de pago: pide verificarlo sin esperar el aviso de Stripe. */
export const confirmarPago = (numero: string) => api(`${rutaEnvio(numero)}/pago/confirmar`, { metodo: "POST" })

/** El dinero se devuelve por fuera; esto solo lo registra. */
export const registrarReembolso = (numero: string, datos: FormData) => api(`${rutaEnvio(numero)}/reembolso`, { metodo: "POST", datos })
