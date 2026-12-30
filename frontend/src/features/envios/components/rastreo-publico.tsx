"use client"

import { CheckCircle2, Clock, PackageSearch } from "lucide-react"
import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Badge } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"
import { fechaHora } from "@/lib/formato"

import { rastrearEnvio } from "../services/envio.service"
import type { Rastreo } from "../types"

export function RastreoPublico() {
  const [r, setR] = useState<Rastreo | null>(null)

  return (
    <Card aria-labelledby="rastreo" className="relative overflow-hidden border-primary/15 p-6 shadow-md sm:p-7">
      <div className="flex items-center gap-3">
        <div className="flex size-11 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground shadow-xs">
          <PackageSearch aria-hidden="true" className="size-5" />
        </div>
        <div>
          <h2 id="rastreo" className="text-lg font-bold">Rastrea tu paquete</h2>
          <p className="text-xs text-muted-foreground">Consulta el avance sin necesidad de iniciar sesión</p>
        </div>
      </div>

      <Formulario
        boton="Consultar envío"
        anchoCompleto
        alEnviar={async (d) => {
          setR(null)
          setR(await rastrearEnvio(String(d.get("numero")).trim().toUpperCase()))
        }}
      >
        <Campo
          nombre="numero"
          etiqueta="Número de rastreo"
          placeholder="Ej. RUTIX-A1B2C3D4E5"
          pattern="[A-Za-z0-9\-]{3,20}"
          maxLength={20}
          autoComplete="off"
          autoCapitalize="characters"
          spellCheck={false}
          className="font-mono uppercase"
          required
        />
      </Formulario>

      <div aria-live="polite" className=" empty:hidden">
        {r && (
          <div className="mt-1 flex flex-col gap-4 rounded-xl border bg-muted/40 p-4">
            <div className="flex flex-wrap items-center justify-between gap-2 border-b pb-3">
              <span className="font-mono text-sm font-bold text-foreground">{r.numero}</span>
              <Badge tono="marca" punto>{r.estado}</Badge>
            </div>
            <ol className="relative ml-2 flex flex-col gap-3.5 border-l-2 border-primary/25 pl-4">
              {r.eventos.map((e, idx) => (
                <li key={e.id} className="relative text-sm">
                  <span
                    aria-hidden="true"
                    className={`absolute top-1 -left-[21px] size-2.5 rounded-full ring-4 ring-card ${idx === 0 ? "bg-primary" : "bg-muted-foreground/40"}`}
                  />
                  <p className="font-semibold text-foreground">{e.estado}</p>
                  <p className="mt-0.5 flex items-center gap-1 text-xs text-muted-foreground">
                    {idx === 0 ? <CheckCircle2 aria-hidden="true" className="size-3 text-primary" /> : <Clock aria-hidden="true" className="size-3" />}
                    {fechaHora(e.fecha)}
                  </p>
                </li>
              ))}
            </ol>
          </div>
        )}
      </div>
    </Card>
  )
}
