"use client"

import { Flame, Package, PlusCircle } from "lucide-react"
import Link from "next/link"

import { Cargando, Fallo, Vacio } from "@/components/common/estado-carga"
import { Filtros } from "@/components/common/filtros"
import { Paginas } from "@/components/common/paginas"
import { Badge, tonoEstadoEnvio, tonoEstadoPago } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { pesos } from "@/lib/formato"
import { useFiltros } from "@/lib/use-filtros"

import { useEnvios } from "../hooks/use-envios"
import { etiquetasPago } from "../types"

const estados = {
  procesando: "Procesando",
  recibido_bodega: "Recibido en bodega",
  cargado_camion: "Cargado en camión",
  en_transito: "En tránsito",
  en_ruta: "En ruta de entrega",
  intento_fallido: "Intento fallido",
  entregado: "Entregado",
  cancelado: "Cancelado",
}

export function ListaEnvios() {
  const filtros = useFiltros()
  const { puede } = useSesion()
  const { data, error, mutate } = useEnvios(filtros.consulta)

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1>Envíos</h1>
          <p className="text-sm text-muted-foreground">Consulta, filtra y abre el seguimiento detallado de cada paquete</p>
        </div>
        {puede("envios.crear") && (
          <Button asChild>
            <Link href="/envios/nuevo"><PlusCircle />Nuevo envío</Link>
          </Button>
        )}
      </div>

      <Filtros filtros={filtros} etiqueta="Número de rastreo o contacto" estados={estados} />

      {error && !data ? (
        <Fallo error={error} reintentar={() => mutate()} />
      ) : !data ? (
        <Cargando />
      ) : data.meta.total === 0 ? (
        <Vacio
          icono={<Package aria-hidden="true" className="size-6" />}
          titulo="No encontramos envíos con estos criterios"
          detalle="Prueba limpiando los filtros o registra un nuevo envío."
          accion={puede("envios.crear") ? <Button asChild size="sm"><Link href="/envios/nuevo"><PlusCircle />Registrar envío</Link></Button> : undefined}
        />
      ) : (
        <>
          <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-envios">
            <table>
              <caption id="t-envios">{data.meta.total} envíos encontrados</caption>
              <thead>
                <tr>
                  <th scope="col">Número</th>
                  <th scope="col">Recibe</th>
                  <th scope="col">Estado</th>
                  <th scope="col">Pago</th>
                  <th scope="col">Repartidor</th>
                  <th scope="col" className="text-right">Costo</th>
                </tr>
              </thead>
              <tbody>
                {data.data.map((e) => (
                  <tr key={e.numero}>
                    <th scope="row">
                      <Link className="font-mono text-sm font-bold text-primary hover:underline" href={`/envios/${e.numero}`}>
                        {e.numero}
                      </Link>
                    </th>
                    <td data-t="Recibe" className="font-medium">{e.contacto.nombre}</td>
                    <td data-t="Estado">
                      <div className="inline-flex flex-wrap items-center gap-1.5">
                        <Badge tono={tonoEstadoEnvio(e.estado)} punto>{e.estado_etiqueta}</Badge>
                        {e.urgente && (
                          <Badge tono="peligro">
                            <Flame aria-hidden="true" className="size-3" />Urgente
                          </Badge>
                        )}
                      </div>
                    </td>
                    <td data-t="Pago">
                      <Badge tono={tonoEstadoPago(e.estado_pago)}>{etiquetasPago[e.estado_pago]}</Badge>
                    </td>
                    <td data-t="Repartidor" className="text-muted-foreground">
                      {e.repartidor?.name ?? "Sin asignar"}
                    </td>
                    <td data-t="Costo" className="font-semibold tabular-nums sm:text-right">
                      {pesos(e.costo_centavos)}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
          <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={(n) => filtros.cambiar({ page: String(n) })} />
        </>
      )}
    </div>
  )
}
