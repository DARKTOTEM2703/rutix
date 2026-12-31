"use client"

import { ArrowLeft, ExternalLink, Flame, Loader2, MapPin, Navigation, Phone, ShieldCheck } from "lucide-react"
import Link from "next/link"
import { useParams, useSearchParams } from "next/navigation"
import { useEffect } from "react"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Badge, tonoEstadoEnvio, tonoEstadoPago } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"
import { confirmarPago } from "@/features/pagos/services/pago.service"
import { fecha, fechaHora, pesos } from "@/lib/formato"

import { useEnvio } from "../hooks/use-envios"
import { etiquetasPago } from "../types"
import { AccionesEnvio } from "./acciones-envio"
import { EtiquetaEnvio } from "./etiqueta-envio"

const nombresTipo: Record<string, string> = {
  documento: "Documento",
  paquete_pequeno: "Paquete pequeño",
  paquete_mediano: "Paquete mediano",
  paquete_grande: "Paquete grande",
  carga_voluminosa: "Carga voluminosa",
}

export function DetalleEnvio() {
  const { numero } = useParams<{ numero: string }>()
  const volvioDePagar = useSearchParams().get("pago") === "listo"
  const { data, error, mutate } = useEnvio(numero, volvioDePagar)

  useEffect(() => {
    if (volvioDePagar) confirmarPago(numero).then(() => mutate()).catch(() => {})
  }, [volvioDePagar, numero, mutate])

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  const { data: e, acciones: a } = data
  const datos: { etiqueta: string; valor: React.ReactNode }[] = [
    {
      etiqueta: "Recibe",
      valor: (
        <span className="inline-flex flex-wrap items-center gap-2 font-medium">
          <span>{e.contacto.nombre}</span>
          <a className="inline-flex items-center gap-1 rounded-lg bg-primary/10 px-2 py-0.5 text-xs font-semibold text-primary hover:bg-primary/15" href={`tel:${e.contacto.telefono}`}>
            <Phone aria-hidden="true" className="size-3" />{e.contacto.telefono}
          </a>
        </span>
      ),
    },
    { etiqueta: "Paquete", valor: `${nombresTipo[e.tipo_paquete] ?? e.tipo_paquete} · ${e.peso_kg} kg` },
    { etiqueta: "Contenido", valor: e.descripcion },
    { etiqueta: "Notas", valor: e.notas },
    { etiqueta: "Entrega deseada", valor: e.fecha_entrega && fecha(e.fecha_entrega) },
    { etiqueta: "Repartidor", valor: e.repartidor?.name ?? "Sin asignar" },
    { etiqueta: "Costo", valor: <span className="font-bold tabular-nums">{pesos(e.costo_centavos)}</span> },
    {
      etiqueta: "Ubicación GPS",
      valor: e.ubicacion && (
        <a
          className="inline-flex items-center gap-1 font-medium text-primary hover:underline"
          target="_blank"
          rel="noreferrer"
          href={`https://www.openstreetmap.org/?mlat=${e.ubicacion.lat}&mlon=${e.ubicacion.lng}#map=15/${e.ubicacion.lat}/${e.ubicacion.lng}`}
        >
          Ver en el mapa <ExternalLink aria-hidden="true" className="size-3.5" />
        </a>
      ),
    },
  ]

  return (
    <div className="flex flex-col gap-6">
      <div className="no-imprimir">
        <Link href="/envios" className="inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground">
          <ArrowLeft aria-hidden="true" className="size-4" />
          Volver a envíos
        </Link>
      </div>

      <div className="flex flex-wrap items-start justify-between gap-4 rounded-2xl border bg-card/95 p-6 shadow-xs">
        <div className="flex flex-col gap-2.5">
          <h1 className="font-mono text-2xl break-all sm:text-3xl">{e.numero}</h1>
          <div className="flex flex-wrap items-center gap-2">
            <Badge tono={tonoEstadoEnvio(e.estado)} punto>{e.estado_etiqueta}</Badge>
            <Badge tono={tonoEstadoPago(e.estado_pago)}>{etiquetasPago[e.estado_pago]}</Badge>
            {e.urgente && <Badge tono="peligro"><Flame aria-hidden="true" className="size-3" />Urgente</Badge>}
            {e.asegurado && <Badge tono="info"><ShieldCheck aria-hidden="true" className="size-3" />Asegurado</Badge>}
          </div>
        </div>
        <EtiquetaEnvio envio={e} />
      </div>

      {volvioDePagar && e.estado_pago === "pendiente" && (
        <div role="status" className="no-imprimir flex items-center gap-3 rounded-2xl border border-blue-500/30 bg-blue-500/8 p-4 text-sm font-medium text-blue-700 dark:text-blue-300">
          <Loader2 aria-hidden="true" className="size-4 animate-spin" />
          <span>Estamos confirmando tu pago con el banco…</span>
        </div>
      )}

      <div className="no-imprimir grid items-start gap-6 lg:grid-cols-[1.45fr_1fr]">
        <div className="flex flex-col gap-6">
          {/* Ruta Origen -> Destino */}
          <Card className="gap-4">
            <h2 className="text-base">Ruta del envío</h2>
            <div className="relative flex flex-col gap-4 pl-6">
              <span aria-hidden="true" className="absolute top-3 bottom-3 left-2 w-0.5 bg-border" />
              <div className="relative">
                <Navigation aria-hidden="true" className="absolute top-0.5 -left-6 size-4 text-muted-foreground" />
                <p className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Origen</p>
                <p className="mt-0.5 text-sm font-medium">{e.origen}</p>
              </div>
              <div className="relative">
                <MapPin aria-hidden="true" className="absolute top-0.5 -left-6 size-4 text-primary" />
                <p className="text-xs font-semibold tracking-wide text-primary uppercase">Destino</p>
                <p className="mt-0.5 text-sm font-semibold">{e.destino}</p>
              </div>
            </div>
          </Card>

          {/* Ficha del paquete */}
          <Card>
            <h2 className="text-base">Ficha del paquete</h2>
            <dl className="grid grid-cols-1 gap-y-3 border-t pt-4 text-sm sm:grid-cols-[140px_1fr] sm:gap-x-6">
              {datos.filter((d) => d.valor).map(({ etiqueta, valor }) => (
                <div key={etiqueta} className="contents">
                  <dt className="font-medium text-muted-foreground">{etiqueta}</dt>
                  <dd className="min-w-0 break-words pb-2 sm:pb-0">{valor}</dd>
                </div>
              ))}
            </dl>
            {/* eslint-disable-next-line @next/next/no-img-element */}
            {e.imagen && <img src={e.imagen} alt="Foto del paquete" className="mt-2 max-h-96 w-full rounded-xl border object-contain bg-muted/30" />}
          </Card>

          {/* Historial en línea de tiempo */}
          <Card aria-labelledby="historial">
            <h2 id="historial" className="text-base">Bitácora de seguimiento</h2>
            <ol className="relative ml-2 flex flex-col gap-4 border-l-2 border-primary/25 pl-5">
              {e.eventos?.map((v, idx) => (
                <li key={v.id} className="relative text-sm">
                  <span
                    aria-hidden="true"
                    className={`absolute top-1.5 -left-[25px] size-2.5 rounded-full ring-4 ring-card ${idx === 0 ? "bg-primary" : "bg-muted-foreground/40"}`}
                  />
                  <p className="font-semibold text-foreground">
                    {v.estado}
                    {v.nota && <span className="font-normal text-muted-foreground"> — {v.nota}</span>}
                  </p>
                  <p className="mt-0.5 text-xs text-muted-foreground">
                    {fechaHora(v.fecha)}{v.usuario && ` · ${v.usuario}`}
                  </p>
                </li>
              ))}
            </ol>
          </Card>
        </div>

        <div className="flex flex-col gap-5">
          <AccionesEnvio envio={e} acciones={a} alCambiar={() => mutate()} />
        </div>
      </div>
    </div>
  )
}
