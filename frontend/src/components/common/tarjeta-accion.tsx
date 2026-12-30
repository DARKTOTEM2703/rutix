"use client"

import type { ReactNode } from "react"

import { Card } from "@/components/ui/card"

import { Formulario } from "./formulario"

type Props = {
  titulo: string
  icono?: ReactNode
  boton: string
  enviar: (datos: FormData) => Promise<unknown>
  alTerminar?: () => Promise<unknown>
  confirmar?: string
  children?: ReactNode
}

/** Una acción con su formulario. Con `confirmar` pide una segunda confirmación antes de enviar. */
export function TarjetaAccion({ titulo, icono, boton, enviar, alTerminar, confirmar, children }: Props) {
  return (
    <Card className="p-5">
      <div className="flex items-center gap-2.5">
        {icono && <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">{icono}</span>}
        <h2 className="text-base">{titulo}</h2>
      </div>
      <Formulario
        boton={boton}
        anchoCompleto
        alEnviar={async (d) => {
          if (confirmar && !window.confirm(confirmar)) return
          await enviar(d)
          await alTerminar?.()
        }}
      >
        {children}
      </Formulario>
    </Card>
  )
}
