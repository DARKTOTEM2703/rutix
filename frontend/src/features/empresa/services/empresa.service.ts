import { api } from "@/lib/api"

export const guardarEmpresa = (datos: FormData) => api("/api/empresa", { metodo: "POST", datos })
