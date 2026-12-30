"use client"

import type { ReactNode } from "react"

import { Card } from "@/components/ui/card"

import { Formulario } from "./formulario"

type Props = {
  titulo: string
  boton: string
  enviar: (datos: FormData) => Promise<unknown>
  alTerminar?: () => Promise<unknown>
  confirmar?: string
  children?: ReactNode
}

/** Una acción con su formulario. Con `confirmar` pide una segunda confirmación antes de enviar. */
export function TarjetaAccion({ titulo, boton, enviar, alTerminar, confirmar, children }: Props) {
  return (
    <Card>
      <h2>{titulo}</h2>
      <Formulario boton={boton} alEnviar={async (d) => {
        if (confirmar && !window.confirm(confirmar)) return
        await enviar(d)
        await alTerminar?.()
      }}>{children}</Formulario>
    </Card>
  )
}
