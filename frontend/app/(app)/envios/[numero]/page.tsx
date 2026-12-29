"use client"

import { useParams, useSearchParams } from "next/navigation"
import { useState } from "react"
import useSWR from "swr"

import { Etiqueta } from "@/components/etiqueta"
import { Cargando, Fallo } from "@/components/estado-carga"
import { Campo, Formulario, Opciones } from "@/components/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"
import { api, fechaHora, pesos } from "@/lib/api"
import type { Acciones, Envio } from "@/lib/tipos"

export default function Detalle() {
  const { numero } = useParams<{ numero: string }>()
  const volvioDePagar = useSearchParams().get("pago") === "listo"
  const url = `/api/envios/${encodeURIComponent(numero)}`
  const { data, error, mutate } = useSWR<{ data: Envio; acciones: Acciones }>(url, api, {
    refreshInterval: (d) => (volvioDePagar && d?.data.estado_pago === "pendiente" ? 3_000 : 0),
  })
  const [ubicacion, setUbicacion] = useState("")

  if (error) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  const { data: e, acciones: a } = data
  const enviar = async (ruta: string, datos: FormData, metodo: "POST" | "PUT" = "POST") => {
    await api(`${url}/${ruta}`, { metodo, datos })
    await mutate()
  }
  const datos: [string, React.ReactNode][] = [
    ["Recibe", <>{e.contacto.nombre}, <a className="text-primary underline" href={`tel:${e.contacto.telefono}`}>{e.contacto.telefono}</a></>],
    ["Origen", e.origen],
    ["Destino", e.destino],
    ["Paquete", `${e.tipo_paquete}, ${e.peso_kg} kg${e.asegurado ? ", asegurado" : ""}${e.urgente ? ", urgente" : ""}`],
    ["Contenido", e.descripcion],
    ["Notas", e.notas],
    ["Repartidor", e.repartidor?.name ?? "Sin asignar"],
    ["Costo", `${pesos(e.costo_centavos)}, ${e.estado_pago}`],
    ["Ubicación", e.ubicacion && <a className="text-primary underline" target="_blank" rel="noreferrer" href={`https://www.openstreetmap.org/?mlat=${e.ubicacion.lat}&mlon=${e.ubicacion.lng}#map=15/${e.ubicacion.lat}/${e.ubicacion.lng}`}>Ver en el mapa</a>],
  ]

  return (
    <>
      <div className="flex flex-wrap items-start justify-between gap-4">
        <div><h1 className="break-all">{e.numero}</h1><p className="text-lg">{e.estado_etiqueta}</p></div>
        <Etiqueta envio={e} />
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
          {a.pagar && <Card><h2>Pago</h2><Formulario boton={`Pagar ${pesos(e.costo_centavos)}`} alEnviar={async () => {
            const r = await api<{ url: string }>(`${url}/pago`, { metodo: "POST" })
            window.location.assign(r.url)
          }} /></Card>}
          {a.entregar && <Card><h2>Confirmar entrega</h2><Formulario boton="Confirmar entrega" alEnviar={(d) => enviar("entrega", d)}>
            <Campo nombre="pin" etiqueta="PIN de quien recibe" inputMode="numeric" pattern="\d{6}" maxLength={6} autoComplete="off" ayuda="6 dígitos." required />
          </Formulario></Card>}
          {a.estados.length > 0 && <Card key={e.estado}><h2>Cambiar estado</h2><Formulario boton="Actualizar estado" alEnviar={(d) => enviar("estado", d)}>
            <Opciones nombre="estado" etiqueta="Nuevo estado" required>{a.estados.map((s) => <option key={s.clave} value={s.clave}>{s.etiqueta}</option>)}</Opciones>
            <Campo nombre="nota" etiqueta="Nota" maxLength={500} />
          </Formulario></Card>}
          {a.repartidores && a.repartidores.length > 0 && <Card><h2>Repartidor</h2><Formulario boton="Asignar" alEnviar={(d) => enviar("repartidor", d)}>
            <Opciones nombre="repartidor_id" etiqueta="Asignar a" defaultValue={e.repartidor?.id ?? ""} required>
              <option value="" disabled>Elige un repartidor</option>{a.repartidores.map((r) => <option key={r.id} value={r.id}>{r.nombre}</option>)}
            </Opciones>
          </Formulario></Card>}
          {a.cobrar && <Card><h2>Registrar cobro</h2><Formulario boton={`Registrar ${pesos(e.costo_centavos)}`} alEnviar={(d) => enviar("cobro", d)}>
            <Opciones nombre="metodo" etiqueta="Forma de pago" required><option value="efectivo">Efectivo</option><option value="transferencia">Transferencia</option></Opciones>
            <Campo nombre="referencia" etiqueta="Referencia" ayuda="Obligatoria para transferencias." maxLength={100} />
          </Formulario></Card>}
          {a.ubicar && <Card><h2>Ubicación</h2>
            <Button variant="outline" onClick={() => {
              setUbicacion("Obteniendo ubicación…")
              navigator.geolocation.getCurrentPosition(async (p) => {
                try {
                  await api(`${url}/ubicacion`, { metodo: "PUT", datos: { lat: p.coords.latitude, lng: p.coords.longitude } })
                  setUbicacion("Ubicación actualizada.")
                  await mutate()
                } catch (f) { setUbicacion((f as Error).message) }
              }, () => setUbicacion("No se pudo obtener la ubicación. Revisa el permiso del navegador."), { enableHighAccuracy: true, timeout: 15_000 })
            }}>Actualizar mi ubicación</Button>
            <p role="status">{ubicacion}</p></Card>}
        </div>
      </div>
    </>
  )
}
