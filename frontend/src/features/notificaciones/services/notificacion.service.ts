import { api } from "@/lib/api"

export const marcarAvisosLeidos = () => api("/api/avisos/leer", { metodo: "POST" })
