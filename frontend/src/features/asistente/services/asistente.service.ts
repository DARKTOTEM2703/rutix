import { api } from "@/lib/api"

export type Mensaje = { rol: "persona" | "asistente"; texto: string }

/** Solo se mandan los últimos mensajes: cada uno cuesta. */
export const preguntar = (mensaje: string, anteriores: Mensaje[]) =>
  api<{ respuesta: string }>("/api/asistente", { metodo: "POST", datos: { mensaje, historial: anteriores.slice(-6) } })
