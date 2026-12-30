"use client"

import Link from "next/link"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Filtros } from "@/components/common/filtros"
import { Paginas } from "@/components/common/paginas"
import { pesos } from "@/lib/formato"
import { useFiltros } from "@/lib/use-filtros"

import { useEnvios } from "../hooks/use-envios"
import { etiquetasPago } from "../types"

const estados = { procesando: "Procesando", recibido_bodega: "Recibido en bodega", cargado_camion: "Cargado en camión", en_transito: "En tránsito", en_ruta: "En ruta de entrega", intento_fallido: "Intento fallido", entregado: "Entregado", cancelado: "Cancelado" }

export function ListaEnvios() {
  const filtros = useFiltros()
  const { data, error, mutate } = useEnvios(filtros.consulta)

  return (
    <>
      <h1>Envíos</h1>
      <Filtros filtros={filtros} etiqueta="Número o contacto" estados={estados} />
      {error && !data ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : data.meta.total === 0 ? <p>No hay envíos con estos filtros.</p> : <>
        <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-envios"><table>
          <caption id="t-envios">{data.meta.total} envíos</caption>
          <thead><tr><th scope="col">Número</th><th scope="col">Contacto</th><th scope="col">Estado</th><th scope="col">Pago</th><th scope="col">Repartidor</th><th scope="col">Costo</th></tr></thead>
          <tbody>{data.data.map((e) => (
            <tr key={e.numero}>
              <th scope="row"><Link className="text-primary underline" href={`/envios/${e.numero}`}>{e.numero}</Link></th>
              <td data-t="Contacto">{e.contacto.nombre}</td>
              <td data-t="Estado">{e.estado_etiqueta}{e.urgente && <strong> · Urgente</strong>}</td>
              <td data-t="Pago">{etiquetasPago[e.estado_pago]}</td>
              <td data-t="Repartidor">{e.repartidor?.name ?? "Sin asignar"}</td>
              <td data-t="Costo" className="tabular-nums">{pesos(e.costo_centavos)}</td>
            </tr>))}</tbody>
        </table></div>
        <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={(n) => filtros.cambiar({ page: String(n) })} />
      </>}
    </>
  )
}
