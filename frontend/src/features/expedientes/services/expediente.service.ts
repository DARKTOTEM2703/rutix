import { api } from "@/lib/api"

export const enviarExpediente = (datos: FormData) => api("/api/expediente", { metodo: "POST", datos })

export const devolverExpediente = (usuarioId: string, datos: FormData) =>
  api(`/api/usuarios/${encodeURIComponent(usuarioId)}/expediente/devolver`, { metodo: "POST", datos })
