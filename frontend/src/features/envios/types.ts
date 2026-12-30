export type EstadoPago = "pendiente" | "pagado" | "por_reembolsar" | "reembolsado"

export const etiquetasPago: Record<EstadoPago, string> = {
  pendiente: "Pendiente", pagado: "Pagado", por_reembolsar: "Por reembolsar", reembolsado: "Reembolsado",
}

export type Envio = {
  numero: string
  estado: string
  estado_etiqueta: string
  estado_pago: EstadoPago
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
  reenviar_pin: boolean
  reembolsar: boolean
  repartidores: { id: number; nombre: string }[] | null
}

export type DetalleEnvio = { data: Envio; acciones: Acciones }

export type Cotizacion = { costo_centavos: number; distancia_km: number }

export type Rastreo = { numero: string; estado: string; eventos: { id: number; estado: string; fecha: string }[] }

export type TotalEstado = { clave: string; etiqueta: string; total: number }
