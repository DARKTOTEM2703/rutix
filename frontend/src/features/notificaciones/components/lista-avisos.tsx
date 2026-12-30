"use client"

import Link from "next/link"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Button } from "@/components/ui/button"
import { fechaHora } from "@/lib/formato"

import { useAvisos } from "../hooks/use-avisos"
import { marcarAvisosLeidos } from "../services/notificacion.service"

export function ListaAvisos() {
  const { data, error, mutate } = useAvisos()

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  return (
    <>
      <div className="flex flex-wrap items-center justify-between gap-4"><h1>Avisos</h1>
        {data.sin_leer > 0 && <Button variant="outline" onClick={async () => { try { await marcarAvisosLeidos(); await mutate() } catch (e) { window.alert((e as Error).message) } }}>Marcar como leídos</Button>}</div>
      {data.avisos.length === 0 ? <p>Aquí verás los cambios de estado de tus envíos.</p> : (
        <ul className="divide-y rounded-lg border bg-card">{data.avisos.map((a) => (
          <li key={a.id} className="p-4"><Link className="text-primary underline" href={`/envios/${a.numero}`}>{a.numero}</Link>: {a.leida ? a.estado : <strong>{a.estado} (nuevo)</strong>}
            <br /><span className="text-sm text-muted-foreground">{fechaHora(a.fecha)}</span></li>
        ))}</ul>
      )}
    </>
  )
}
