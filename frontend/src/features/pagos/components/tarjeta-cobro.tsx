"use client"

import { Campo, Formulario, Opciones } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { pesos } from "@/lib/formato"

import { registrarCobro } from "../services/pago.service"

/** Cobro en efectivo o transferencia que registra el personal. */
export function TarjetaCobro({ numero, centavos, alCobrar }: { numero: string; centavos: number; alCobrar: () => Promise<unknown> }) {
  return (
    <Card>
      <h2>Registrar cobro</h2>
      <Formulario boton={`Registrar ${pesos(centavos)}`} alEnviar={async (d) => { await registrarCobro(numero, d); await alCobrar() }}>
        <Opciones nombre="metodo" etiqueta="Forma de pago" required><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option></Opciones>
        <Campo nombre="referencia" etiqueta="Referencia" ayuda="Obligatoria para transferencias." maxLength={100} />
      </Formulario>
    </Card>
  )
}
