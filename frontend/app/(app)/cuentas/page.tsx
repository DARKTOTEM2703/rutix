"use client"

import { useState } from "react"
import useSWR from "swr"

import { Cargando, Fallo } from "@/components/estado-carga"
import { Paginas } from "@/components/paginas"
import { Button } from "@/components/ui/button"
import { api } from "@/lib/api"
import type { Pagina, Usuario } from "@/lib/tipos"

export default function Cuentas() {
  const [pagina, setPagina] = useState(1)
  const [aviso, setAviso] = useState("")
  const { data, error, mutate } = useSWR<Pagina<Usuario>>(`/api/usuarios?page=${pagina}`, api, { keepPreviousData: true })

  const cambiar = async (u: Usuario, estado: "activo" | "suspendido") => {
    try {
      await api(`/api/usuarios/${u.id}/estado`, { metodo: "POST", datos: { estado } })
      setAviso(`${u.nombre}: cuenta ${estado === "activo" ? "activada" : "suspendida"}.`)
      await mutate()
    } catch (e) { setAviso((e as Error).message) }
  }

  return (
    <>
      <h1>Cuentas</h1>
      <p role="status" className={aviso ? "" : "sr-only"}>{aviso}</p>
      {error ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : <>
        <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-cuentas"><table>
          <caption id="t-cuentas">{data.meta.total} clientes y repartidores</caption>
          <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Vehículo</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
          <tbody>{data.data.map((u) => {
            const accion = u.estado === "activo" ? "Suspender" : u.estado === "pendiente" ? "Aprobar" : "Activar"
            return <tr key={u.id}>
              <th scope="row">{u.nombre}</th>
              <td data-t="Correo" className="break-all">{u.email}</td>
              <td data-t="Rol">{u.rol_etiqueta}</td>
              <td data-t="Vehículo">{u.vehiculo ? `${u.vehiculo}, ${u.placa}` : "No aplica"}</td>
              <td data-t="Estado" className="capitalize">{u.estado}</td>
              <td data-t="Acción"><Button variant="outline" aria-label={`${accion} a ${u.nombre}`} onClick={() => cambiar(u, u.estado === "activo" ? "suspendido" : "activo")}>{accion}</Button></td>
            </tr>
          })}</tbody>
        </table></div>
        <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={setPagina} />
      </>}
    </>
  )
}
