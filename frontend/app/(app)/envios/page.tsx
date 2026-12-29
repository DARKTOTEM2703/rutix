"use client"

import Link from "next/link"
import { useRouter, useSearchParams } from "next/navigation"
import useSWR from "swr"

import { Cargando, Fallo } from "@/components/estado-carga"
import { Paginas } from "@/components/paginas"
import { Button } from "@/components/ui/button"
import { api, pesos } from "@/lib/api"
import type { Envio, Pagina } from "@/lib/tipos"

const estados = { procesando: "Procesando", recibido_bodega: "Recibido en bodega", cargado_camion: "Cargado en camión", en_transito: "En tránsito", en_ruta: "En ruta de entrega", intento_fallido: "Intento fallido", entregado: "Entregado", cancelado: "Cancelado" }

export default function Envios() {
  const router = useRouter()
  const q = useSearchParams()
  const { data, error, mutate } = useSWR<Pagina<Envio>>(`/api/envios?${q}`, api, { keepPreviousData: true })
  const ir = (cambios: Record<string, string>) => {
    const n = new URLSearchParams(q)
    Object.entries(cambios).forEach(([k, v]) => (v ? n.set(k, v) : n.delete(k)))
    router.push(`/envios?${n}`)
  }

  return (
    <>
      <h1>Envíos</h1>
      <search>
        <form key={q.toString()} className="flex flex-wrap items-end gap-4" onSubmit={(e) => {
          e.preventDefault()
          const d = new FormData(e.currentTarget)
          ir({ buscar: String(d.get("buscar")).trim(), estado: String(d.get("estado")), page: "" })
        }}>
          <div className="grow basis-56"><label htmlFor="buscar" className="font-medium">Número o contacto</label><input id="buscar" name="buscar" type="search" maxLength={50} defaultValue={q.get("buscar") ?? ""} className="control mt-1.5" /></div>
          <div className="grow basis-48"><label htmlFor="estado" className="font-medium">Estado</label>
            <select id="estado" name="estado" defaultValue={q.get("estado") ?? ""} className="control mt-1.5">
              <option value="">Todos</option>{Object.entries(estados).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
            </select></div>
          <Button type="submit" className="min-h-12">Filtrar</Button>
        </form>
      </search>
      {error ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : data.meta.total === 0 ? <p>No hay envíos con estos filtros.</p> : <>
        <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-envios"><table>
          <caption id="t-envios">{data.meta.total} envíos</caption>
          <thead><tr><th scope="col">Número</th><th scope="col">Contacto</th><th scope="col">Estado</th><th scope="col">Pago</th><th scope="col">Repartidor</th><th scope="col">Costo</th></tr></thead>
          <tbody>{data.data.map((e) => (
            <tr key={e.numero}>
              <th scope="row"><Link className="text-primary underline" href={`/envios/${e.numero}`}>{e.numero}</Link></th>
              <td data-t="Contacto">{e.contacto.nombre}</td>
              <td data-t="Estado">{e.estado_etiqueta}{e.urgente && <strong> · Urgente</strong>}</td>
              <td data-t="Pago">{e.estado_pago === "pagado" ? "Pagado" : "Pendiente"}</td>
              <td data-t="Repartidor">{e.repartidor?.name ?? "Sin asignar"}</td>
              <td data-t="Costo" className="tabular-nums">{pesos(e.costo_centavos)}</td>
            </tr>))}</tbody>
        </table></div>
        <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={(n) => ir({ page: String(n) })} />
      </>}
    </>
  )
}
