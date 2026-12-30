"use client"

import Link from "next/link"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { useSesion } from "@/features/acceso/hooks/use-sesion"

import { useTotalesPorEstado } from "../hooks/use-envios"

export function PanelEnvios() {
  const { usuario } = useSesion()
  const { data, error, mutate } = useTotalesPorEstado()

  return (
    <>
      <div><h1>Hola, {usuario?.nombre}</h1><p className="text-muted-foreground">{usuario?.rol_etiqueta}</p></div>
      {error && !data ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : (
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
