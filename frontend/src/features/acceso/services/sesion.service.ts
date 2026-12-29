import { api } from "@/lib/api"

export const iniciarSesion = (datos: FormData) => api("/api/sesion", { metodo: "POST", datos })

export const cerrarSesion = () => api("/api/sesion", { metodo: "DELETE" })
