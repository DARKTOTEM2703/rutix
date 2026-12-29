"use client"

import { useState } from "react"

import { Campo, Formulario } from "@/components/formulario"
import { Card } from "@/components/ui/card"
import { api, fechaHora } from "@/lib/api"

type Resultado = { numero: string; estado: string; eventos: { id: number; estado: string; fecha: string }[] }

export function Rastreo() {
  const [r, setR] = useState<Resultado | null>(null)

  return (
    <Card aria-labelledby="rastreo">
      <h2 id="rastreo">Rastrea tu paquete</h2>
      <Formulario boton="Rastrear" alEnviar={async (d) => {
        setR(null)
        setR(await api<Resultado>(`/api/rastreo/${encodeURIComponent(String(d.get("numero")).trim())}`))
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
