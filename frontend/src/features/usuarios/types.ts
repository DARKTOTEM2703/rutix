export type Usuario = {
  id: number
  nombre: string
  email: string
  rol: string
  rol_etiqueta: string
  estado: string
  vehiculo: string | null
  placa: string | null
  telefono: string | null
  permisos?: string[]
  tiene_contrasena?: boolean
  correo_verificado?: boolean
}
