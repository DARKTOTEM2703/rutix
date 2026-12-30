import { api } from "@/lib/api"

export const cambiarEstadoUsuario = (id: number, estado: "activo" | "suspendido", expediente?: string) =>
  api(`/api/usuarios/${id}/estado`, { metodo: "POST", datos: { estado, expediente } })
