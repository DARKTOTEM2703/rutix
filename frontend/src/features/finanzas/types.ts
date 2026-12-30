export type Movimiento = {
  id: number
  tipo: "ingreso" | "egreso"
  concepto: string
  categoria: string
  monto_centavos: number
  fecha: string
}

export type ResumenMensual = {
  mes: string
  resumen: { envios: number; otros_ingresos: number; gastos: number; balance: number }
  por_reembolsar: { numero: string; costo_centavos: number }[]
  movimientos: Movimiento[]
}
