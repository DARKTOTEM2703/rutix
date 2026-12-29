import { api } from "@/lib/api"

export const registrarMovimiento = (datos: FormData) => api("/api/finanzas", { metodo: "POST", datos })
