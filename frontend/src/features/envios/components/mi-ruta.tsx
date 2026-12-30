"use client"

import Link from "next/link"
import { useEffect } from "react"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Button } from "@/components/ui/button"
import { enlaceRuta, PARADAS_MAXIMAS } from "@/lib/mapas"
import { guardarRuta } from "@/lib/ruta-local"

import { useRuta } from "../hooks/use-envios"

export function MiRuta() {
  const { data, error, mutate } = useRuta()

  useEffect(() => {
    if (data) guardarRuta(data.data.map((e) => ({ numero: e.numero, destino: e.destino, nombre: e.contacto.nombre, telefono: e.contacto.telefono })))
  }, [data])

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />
  const paradas = data.data
  const juntas = Math.min(paradas.length, PARADAS_MAXIMAS)

  return (
    <>
      <div className="flex flex-wrap items-center justify-between gap-4">
        <h1>Mi ruta</h1>
        {juntas > 1 && <Button asChild><a href={enlaceRuta(paradas.map((e) => e.destino))} target="_blank" rel="noreferrer">Navegar a las primeras {juntas}</a></Button>}
      </div>
      {paradas.length === 0 ? <p>No tienes entregas pendientes.</p> : (
        <ol className="divide-y rounded-lg border bg-card">{paradas.map((e, i) => (
          <li key={e.numero} className="flex flex-wrap items-center justify-between gap-4 p-4">
            <div className="min-w-0 grow basis-64">
              <p><strong>{i + 1}. {e.destino}</strong></p>
              <p className="text-muted-foreground">{e.contacto.nombre}, <a className="text-primary underline" href={`tel:${e.contacto.telefono}`}>{e.contacto.telefono}</a></p>
              <p><Link className="text-primary underline" href={`/envios/${e.numero}`}>{e.numero}</Link>, {e.estado_etiqueta}{e.urgente && <strong> · Urgente</strong>}</p>
            </div>
            <Button asChild variant="outline"><a href={enlaceRuta([e.destino])} target="_blank" rel="noreferrer" aria-label={`Navegar a ${e.destino}`}>Navegar</a></Button>
          </li>
        ))}</ol>
      )}
    </>
  )
}
