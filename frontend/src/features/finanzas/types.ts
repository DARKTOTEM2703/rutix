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
  movimientos: Movimiento[]
}
