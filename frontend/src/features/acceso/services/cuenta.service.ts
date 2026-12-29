import { api } from "@/lib/api"

export const registrarCuenta = (datos: FormData) => api("/api/registro", { metodo: "POST", datos })

export const reenviarVerificacion = () => api("/api/correo/reenviar", { metodo: "POST" })

export const solicitarContrasena = (datos: FormData) =>
  api<{ message: string }>("/api/contrasena/olvidada", { metodo: "POST", datos })

export const restablecerContrasena = (datos: FormData) => api("/api/contrasena/restablecer", { metodo: "POST", datos })
