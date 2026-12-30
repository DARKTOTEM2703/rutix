"use client"

import Link from "next/link"
import { useState } from "react"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Filtros } from "@/components/common/filtros"
import { Paginas } from "@/components/common/paginas"
import { Button } from "@/components/ui/button"

import { useFiltros } from "@/lib/use-filtros"

import { useUsuarios } from "../hooks/use-usuarios"
import { cambiarEstadoUsuario } from "../services/usuario.service"
import type { Usuario } from "../types"

const estados = { pendiente: "Pendiente", activo: "Activo", suspendido: "Suspendido" }

export function TablaUsuarios() {
  const filtros = useFiltros()
  const [aviso, setAviso] = useState("")
  const { data, error, mutate } = useUsuarios(filtros.consulta)

  const cambiar = async (u: Usuario, estado: "activo" | "suspendido") => {
    if (estado === "suspendido" && !window.confirm(`¿Suspender a ${u.nombre}? Se cerrará su sesión.`)) return
    try {
      await cambiarEstadoUsuario(u.id, estado)
      setAviso(`${u.nombre}: cuenta ${estado === "activo" ? "activada" : "suspendida"}.`)
      await mutate()
    } catch (e) { setAviso((e as Error).message) }
  }

  return (
    <>
      <h1>Cuentas</h1>
      <Filtros filtros={filtros} etiqueta="Nombre, correo, teléfono o placa" estados={estados} />
      <p role="status" className={aviso ? "" : "sr-only"}>{aviso}</p>
      {error && !data ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : data.meta.total === 0 ? <p>No hay cuentas con estos filtros.</p> : <>
        <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-cuentas"><table>
          <caption id="t-cuentas">{data.meta.total} clientes y repartidores</caption>
          <thead><tr><th scope="col">Nombre</th><th scope="col">Correo</th><th scope="col">Rol</th><th scope="col">Vehículo</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead>
          <tbody>{data.data.map((u) => {
            const accion = u.estado === "activo" ? "Suspender" : "Activar"
            return <tr key={u.id}>
              <th scope="row">{u.nombre}</th>
              <td data-t="Correo" className="break-all">{u.email}</td>
              <td data-t="Rol">{u.rol_etiqueta}</td>
              <td data-t="Vehículo">{u.vehiculo ? `${u.vehiculo}, ${u.placa}` : "No aplica"}</td>
              <td data-t="Estado" className="capitalize">{u.estado}</td>
              <td data-t="Acción"><div className="flex flex-wrap items-center gap-3">
                {u.rol === "Repartidor" && <Link className="text-primary underline" href={`/cuentas/${u.id}`} aria-label={`Expediente de ${u.nombre}`}>{u.estado === "pendiente" ? "Revisar expediente" : "Expediente"}</Link>}
                {u.estado !== "pendiente" && <Button variant="outline" aria-label={`${accion} a ${u.nombre}`} onClick={() => cambiar(u, u.estado === "activo" ? "suspendido" : "activo")}>{accion}</Button>}</div></td>
            </tr>
          })}</tbody>
        </table></div>
        <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={(n) => filtros.cambiar({ page: String(n) })} />
      </>}
    </>
  )
}
