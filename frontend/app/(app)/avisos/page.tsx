"use client"

import Link from "next/link"
import useSWR from "swr"

import { Cargando, Fallo } from "@/components/estado-carga"
import { Button } from "@/components/ui/button"
import { api, fechaHora } from "@/lib/api"

type Datos = { sin_leer: number; avisos: { id: string; numero: string | null; estado: string | null; leida: boolean; fecha: string }[] }

export default function Avisos() {
  const { data, error, mutate } = useSWR<Datos>("/api/avisos", api)

  if (error) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  return (
    <>
      <div className="flex flex-wrap items-center justify-between gap-4"><h1>Avisos</h1>
        {data.sin_leer > 0 && <Button variant="outline" onClick={async () => { await api("/api/avisos/leer", { metodo: "POST" }); await mutate() }}>Marcar como leídos</Button>}</div>
      {data.avisos.length === 0 ? <p>Aquí verás los cambios de estado de tus envíos.</p> : (
        <ul className="divide-y rounded-lg border bg-card">{data.avisos.map((a) => (
          <li key={a.id} className="p-4"><Link className="text-primary underline" href={`/envios/${a.numero}`}>{a.numero}</Link>: {a.leida ? a.estado : <strong>{a.estado} (nuevo)</strong>}
            <br /><span className="text-sm text-muted-foreground">{fechaHora(a.fecha)}</span></li>
        ))}</ul>
      )}
    </>
  )
}
