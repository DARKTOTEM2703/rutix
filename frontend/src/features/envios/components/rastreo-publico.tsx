"use client"

import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { fechaHora } from "@/lib/formato"

import { rastrearEnvio } from "../services/envio.service"
import type { Rastreo } from "../types"

export function RastreoPublico() {
  const [r, setR] = useState<Rastreo | null>(null)

  return (
    <Card aria-labelledby="rastreo">
      <h2 id="rastreo">Rastrea tu paquete</h2>
      <Formulario boton="Rastrear" alEnviar={async (d) => {
        setR(null)
        setR(await rastrearEnvio(String(d.get("numero")).trim()))
      }}>
        <Campo nombre="numero" etiqueta="Número de rastreo" pattern="[A-Za-z0-9\-]{3,20}" maxLength={20} autoComplete="off" autoCapitalize="characters" spellCheck={false} required />
      </Formulario>
      <div aria-live="polite">
        {r && <>
          <p className="font-semibold">{r.numero}: {r.estado}</p>
          <ol className="mt-3 flex flex-col gap-2">{r.eventos.map((e) => <li key={e.id}>{e.estado} <span className="text-muted-foreground">{fechaHora(e.fecha)}</span></li>)}</ol>
        </>}
      </div>
    </Card>
  )
}
