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
  correo_verificado?: boolean
}

export type Envio = {
  numero: string
  estado: string
  estado_etiqueta: string
  estado_pago: "pendiente" | "pagado"
  costo_centavos: number
  urgente: boolean
  asegurado: boolean
  contacto: { nombre: string; telefono: string }
  origen: string
  destino: string
  tipo_paquete: string
  peso_kg: number
  distancia_km: number | null
  descripcion: string | null
  notas: string | null
  fecha_entrega: string | null
  imagen: string | null
  ubicacion: { lat: number; lng: number } | null
  repartidor: { id: number; name: string } | null
  creado_en: string
  eventos?: { id: number; estado: string; nota: string | null; usuario: string | null; fecha: string }[]
}

export type Acciones = {
  estados: { clave: string; etiqueta: string }[]
  pagar: boolean
  cobrar: boolean
  entregar: boolean
  ubicar: boolean
  repartidores: { id: number; nombre: string }[] | null
}

export type Pagina<T> = { data: T[]; meta: { current_page: number; last_page: number; total: number } }
