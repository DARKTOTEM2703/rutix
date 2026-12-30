import { api } from "@/lib/api"

import { rutaEnvio } from "./envio.service"

export const cambiarEstado = (numero: string, datos: FormData) => api(`${rutaEnvio(numero)}/estado`, { metodo: "POST", datos })

export const asignarRepartidor = (numero: string, datos: FormData) => api(`${rutaEnvio(numero)}/repartidor`, { metodo: "POST", datos })

export const confirmarEntrega = (numero: string, datos: FormData) => api(`${rutaEnvio(numero)}/entrega`, { metodo: "POST", datos })

export const actualizarUbicacion = (numero: string, datos: { lat: number; lng: number }) =>
  api(`${rutaEnvio(numero)}/ubicacion`, { metodo: "PUT", datos })

export const reenviarPin = (numero: string) => api(`${rutaEnvio(numero)}/pin`, { metodo: "POST" })
