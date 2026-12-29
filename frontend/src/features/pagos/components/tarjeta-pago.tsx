"use client"

import { Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { pesos } from "@/lib/formato"

import { iniciarPago } from "../services/pago.service"

/** Pago en línea: lleva a la página de la pasarela. */
export function TarjetaPago({ numero, centavos }: { numero: string; centavos: number }) {
  return (
    <Card>
      <h2>Pago</h2>
      <Formulario boton={`Pagar ${pesos(centavos)}`} alEnviar={async () => {
        const { url } = await iniciarPago(numero)
        window.location.assign(url)
      }} />
    </Card>
  )
}
