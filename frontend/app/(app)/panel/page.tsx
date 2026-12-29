"use client"

import Link from "next/link"
import useSWR from "swr"

import { Cargando, Fallo } from "@/components/estado-carga"
import { api } from "@/lib/api"
import { useSesion } from "@/lib/sesion"

export default function Panel() {
  const { usuario } = useSesion()
  const { data, error, mutate } = useSWR<{ estados: { clave: string; etiqueta: string; total: number }[] }>("/api/panel", api, { refreshInterval: 30_000 })

  return (
    <>
      <div><h1>Hola, {usuario?.nombre}</h1><p className="text-muted-foreground">{usuario?.rol_etiqueta}</p></div>
      {error ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : (
        <ul className="grid grid-cols-2 gap-px overflow-hidden rounded-lg border bg-border md:grid-cols-4">
          {data.estados.map((e) => (
            <li key={e.clave} className="bg-card">
              <Link href={`/envios?estado=${e.clave}`} className="flex h-full flex-col p-5 hover:bg-muted">
                <span className="text-3xl font-semibold tabular-nums">{e.total}</span><span>{e.etiqueta}</span>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </>
  )
}
