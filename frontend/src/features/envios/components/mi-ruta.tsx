"use client"

import { CheckCircle2, Flame, Navigation, Phone } from "lucide-react"
import Link from "next/link"
import { useEffect } from "react"

import { Cargando, Fallo, Vacio } from "@/components/common/estado-carga"
import { Badge, tonoEstadoEnvio } from "@/components/ui/badge"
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
    <div className="flex flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1>Mi ruta de hoy</h1>
          <p className="text-sm text-muted-foreground">Se guarda automáticamente en este dispositivo por si pierdes señal</p>
        </div>
        {juntas > 1 && (
          <Button asChild>
            <a href={enlaceRuta(paradas.map((e) => e.destino))} target="_blank" rel="noreferrer">
              <Navigation />
              Navegar a las primeras {juntas}
            </a>
          </Button>
        )}
      </div>

      {paradas.length === 0 ? (
        <Vacio
          icono={<CheckCircle2 aria-hidden="true" className="size-6" />}
          titulo="No tienes entregas pendientes"
          detalle="Cuando te asignen paquetes listos para reparto aparecerán aquí ordenados."
        />
      ) : (
        <ol className="flex flex-col gap-3">
          {paradas.map((e, i) => (
            <li key={e.numero} className="flex flex-wrap items-center justify-between gap-4 rounded-2xl border bg-card p-5 shadow-xs">
              <div className="flex min-w-0 grow basis-64 items-start gap-3.5">
                <span className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary font-mono text-sm font-bold text-primary-foreground">
                  {i + 1}
                </span>
                <div className="flex min-w-0 flex-col gap-1.5">
                  <p className="font-semibold text-foreground">{e.destino}</p>
                  <div className="flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                    <span>{e.contacto.nombre}</span>
                    <a className="inline-flex items-center gap-1 rounded-lg bg-muted px-2 py-0.5 text-xs font-medium text-foreground hover:bg-primary/10 hover:text-primary" href={`tel:${e.contacto.telefono}`}>
                      <Phone aria-hidden="true" className="size-3" />
                      {e.contacto.telefono}
                    </a>
                  </div>
                  <div className="flex flex-wrap items-center gap-2 pt-0.5">
                    <Link className="font-mono text-xs font-bold text-primary hover:underline" href={`/envios/${e.numero}`}>
                      {e.numero}
                    </Link>
                    <Badge tono={tonoEstadoEnvio(e.estado)}>{e.estado_etiqueta}</Badge>
                    {e.urgente && <Badge tono="peligro"><Flame aria-hidden="true" className="size-3" />Urgente</Badge>}
                  </div>
                </div>
              </div>
              <div className="flex items-center gap-2">
                <Button asChild variant="outline" size="sm">
                  <Link href={`/envios/${e.numero}`}>Abrir</Link>
                </Button>
                <Button asChild size="sm">
                  <a href={enlaceRuta([e.destino])} target="_blank" rel="noreferrer" aria-label={`Navegar a ${e.destino}`}>
                    <Navigation />
                    Mapa
                  </a>
                </Button>
              </div>
            </li>
          ))}
        </ol>
      )}
    </div>
  )
}
