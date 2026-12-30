"use client"

import { useParams, useSearchParams } from "next/navigation"
import { useEffect } from "react"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Card } from "@/components/ui/card"
import { confirmarPago } from "@/features/pagos/services/pago.service"
import { fechaHora, pesos } from "@/lib/formato"

import { useEnvio } from "../hooks/use-envios"
import { etiquetasPago } from "../types"
import { AccionesEnvio } from "./acciones-envio"
import { EtiquetaEnvio } from "./etiqueta-envio"

export function DetalleEnvio() {
  const { numero } = useParams<{ numero: string }>()
  const volvioDePagar = useSearchParams().get("pago") === "listo"
  const { data, error, mutate } = useEnvio(numero, volvioDePagar)

  useEffect(() => {
    // Si falla no pasa nada: el aviso de Stripe lo confirma por su cuenta.
    if (volvioDePagar) confirmarPago(numero).then(() => mutate()).catch(() => {})
  }, [volvioDePagar, numero, mutate])

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  const { data: e, acciones: a } = data
  const datos: [string, React.ReactNode][] = [
    ["Recibe", <>{e.contacto.nombre}, <a className="text-primary underline" href={`tel:${e.contacto.telefono}`}>{e.contacto.telefono}</a></>],
    ["Origen", e.origen],
    ["Destino", e.destino],
    ["Paquete", `${e.tipo_paquete}, ${e.peso_kg} kg${e.asegurado ? ", asegurado" : ""}${e.urgente ? ", urgente" : ""}`],
    ["Contenido", e.descripcion],
    ["Notas", e.notas],
    ["Repartidor", e.repartidor?.name ?? "Sin asignar"],
    ["Costo", `${pesos(e.costo_centavos)}, ${etiquetasPago[e.estado_pago].toLowerCase()}`],
    ["Ubicación", e.ubicacion && <a className="text-primary underline" target="_blank" rel="noreferrer" href={`https://www.openstreetmap.org/?mlat=${e.ubicacion.lat}&mlon=${e.ubicacion.lng}#map=15/${e.ubicacion.lat}/${e.ubicacion.lng}`}>Ver en el mapa</a>],
  ]

  return (
    <>
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div><h1 className="break-all">{e.numero}</h1><p className="text-lg">{e.estado_etiqueta}</p></div>
        <EtiquetaEnvio envio={e} />
      </div>
      {volvioDePagar && e.estado_pago === "pendiente" && <p role="status" className="no-imprimir">Estamos confirmando tu pago con el banco…</p>}
      <div className="no-imprimir grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
        <div className="flex flex-col gap-6">
          <Card>
            <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-3">
              {datos.filter(([, v]) => v).map(([k, v]) => <div key={k} className="contents"><dt className="text-muted-foreground">{k}</dt><dd className="min-w-0 break-words">{v}</dd></div>)}
            </dl>
            {/* Requiere la sesión, así que no pasa por el optimizador de imágenes. */}
            {/* eslint-disable-next-line @next/next/no-img-element */}
            {e.imagen && <img src={e.imagen} alt="Foto del paquete" className="max-w-full rounded-md" />}
          </Card>
          <Card aria-labelledby="historial"><h2 id="historial">Historial</h2>
            <ol className="flex flex-col gap-3">{e.eventos?.map((v) => (
              <li key={v.id}><strong>{v.estado}</strong>{v.nota && <>: {v.nota}</>}<br /><span className="text-sm text-muted-foreground">{fechaHora(v.fecha)}{v.usuario && ` · ${v.usuario}`}</span></li>
            ))}</ol>
          </Card>
        </div>
        <div className="flex flex-col gap-6">
          <AccionesEnvio envio={e} acciones={a} alCambiar={() => mutate()} />
        </div>
      </div>
    </>
  )
}
