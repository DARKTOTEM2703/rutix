import type { Usuario } from "@/features/usuarios/types"

export type Expediente = {
  fecha_nacimiento: string
  edad: number
  tipo_licencia: string
  num_licencia: string
  licencia_vence: string
  licencia_vencida: boolean
  anos_experiencia: number
  tipo_vehiculo: string
  vehiculo: string
  placa: string | null
  capacidad_toneladas: number
  conocimiento_rutas: boolean
  certificacion_carga: boolean
  certificacion_medica: boolean
  carta_no_antecedentes: boolean
  documentos: { tipo: "foto" | "identificacion" | "licencia"; url: string }[]
  enviado_en: string
  motivo_devolucion: string | null
}

export type RespuestaExpediente = { usuario: Usuario; expediente: Expediente | null }
