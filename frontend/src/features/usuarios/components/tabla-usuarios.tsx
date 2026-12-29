"use client"

import Link from "next/link"
import { useRouter, useSearchParams } from "next/navigation"
import { useState } from "react"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Paginas } from "@/components/common/paginas"
import { Button } from "@/components/ui/button"

import { useUsuarios } from "../hooks/use-usuarios"
import { cambiarEstadoUsuario } from "../services/usuario.service"
import type { Usuario } from "../types"

export function TablaUsuarios() {
  const router = useRouter()
  const q = useSearchParams()
  const [aviso, setAviso] = useState("")
  const { data, error, mutate } = useUsuarios(q.toString())

  const ir = (cambios: Record<string, string>) => {
    const n = new URLSearchParams(q)
    Object.entries(cambios).forEach(([k, v]) => (v ? n.set(k, v) : n.delete(k)))
    router.push(`/cuentas?${n}`)
  }

  const cambiar = async (u: Usuario, estado: "activo" | "suspendido") => {
    try {
      await cambiarEstadoUsuario(u.id, estado)
      setAviso(`${u.nombre}: cuenta ${estado === "activo" ? "activada" : "suspendida"}.`)
      await mutate()
    } catch (e) { setAviso((e as Error).message) }
  }

  return (
    <>
      <h1>Cuentas</h1>
      <search>
        <form key={q.toString()} className="flex flex-wrap items-end gap-4" onSubmit={(e) => {
          e.preventDefault()
          const d = new FormData(e.currentTarget)
          ir({ buscar: String(d.get("buscar")).trim(), estado: String(d.get("estado")), page: "" })
        }}>
          <div className="grow basis-56"><label htmlFor="buscar" className="font-medium">Nombre, correo, teléfono o placa</label><input id="buscar" name="buscar" type="search" maxLength={50} autoComplete="off" autoCapitalize="none" autoCorrect="off" spellCheck={false} defaultValue={q.get("buscar") ?? ""} className="control mt-1.5" /></div>
          <div className="grow basis-48"><label htmlFor="estado" className="font-medium">Estado</label>
            <select id="estado" name="estado" defaultValue={q.get("estado") ?? ""} className="control mt-1.5">
              <option value="">Todos</option><option value="pendiente">Pendiente</option><option value="activo">Activo</option><option value="suspendido">Suspendido</option>
            </select></div>
          <Button type="submit" className="min-h-12">Filtrar</Button>
        </form>
      </search>
      <p role="status" className={aviso ? "" : "sr-only"}>{aviso}</p>
      {error ? <Fallo error={error} reintentar={() => mutate()} /> : !data ? <Cargando /> : data.meta.total === 0 ? <p>No hay cuentas con estos filtros.</p> : <>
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
        <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={(n) => ir({ page: String(n) })} />
      </>}
    </>
  )
}
