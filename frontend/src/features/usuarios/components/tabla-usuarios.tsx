"use client"

import { CheckCircle2, FileSearch, Users } from "lucide-react"
import Link from "next/link"
import { useState } from "react"

import { Cargando, Fallo, Vacio } from "@/components/common/estado-carga"
import { Filtros } from "@/components/common/filtros"
import { Paginas } from "@/components/common/paginas"
import { Badge, tonoEstadoCuenta } from "@/components/ui/badge"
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
    } catch (e) {
      setAviso((e as Error).message)
    }
  }

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1>Cuentas</h1>
        <p className="text-sm text-muted-foreground">Administración de clientes, repartidores y revisión de expedientes</p>
      </div>

      <Filtros filtros={filtros} etiqueta="Nombre, correo, teléfono o placa" estados={estados} />

      <div
        role="status"
        className={aviso ? "flex items-center gap-2 rounded-xl border bg-card px-4 py-3 text-sm font-medium shadow-2xs" : "sr-only"}
      >
        {aviso && <CheckCircle2 aria-hidden="true" className="size-4 text-primary" />}
        <span>{aviso}</span>
      </div>

      {error && !data ? (
        <Fallo error={error} reintentar={() => mutate()} />
      ) : !data ? (
        <Cargando />
      ) : data.meta.total === 0 ? (
        <Vacio
          icono={<Users aria-hidden="true" className="size-6" />}
          titulo="No hay cuentas con estos filtros"
          detalle="Prueba con otro término de búsqueda o cambia el filtro de estado."
        />
      ) : (
        <>
          <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-cuentas">
            <table>
              <caption id="t-cuentas">{data.meta.total} clientes y repartidores</caption>
              <thead>
                <tr>
                  <th scope="col">Nombre</th>
                  <th scope="col">Correo</th>
                  <th scope="col">Rol</th>
                  <th scope="col">Vehículo</th>
                  <th scope="col">Estado</th>
                  <th scope="col">Acciones</th>
                </tr>
              </thead>
              <tbody>
                {data.data.map((u) => {
                  const accion = u.estado === "activo" ? "Suspender" : "Activar"
                  return (
                    <tr key={u.id}>
                      <th scope="row">{u.nombre}</th>
                      <td data-t="Correo" className="break-all text-muted-foreground">{u.email}</td>
                      <td data-t="Rol"><Badge tono="neutral">{u.rol_etiqueta}</Badge></td>
                      <td data-t="Vehículo" className="text-muted-foreground">{u.vehiculo ? `${u.vehiculo} · ${u.placa}` : "—"}</td>
                      <td data-t="Estado">
                        <Badge tono={tonoEstadoCuenta(u.estado)} punto className="capitalize">{u.estado}</Badge>
                      </td>
                      <td data-t="Acciones">
                        <div className="flex flex-wrap items-center gap-2">
                          {u.rol === "Repartidor" && (
                            <Button asChild variant={u.estado === "pendiente" ? "default" : "outline"} size="sm">
                              <Link href={`/cuentas/${u.id}`} aria-label={`Expediente de ${u.nombre}`}>
                                <FileSearch />
                                {u.estado === "pendiente" ? "Revisar expediente" : "Expediente"}
                              </Link>
                            </Button>
                          )}
                          {u.estado !== "pendiente" && (
                            <Button
                              variant="outline"
                              size="sm"
                              aria-label={`${accion} a ${u.nombre}`}
                              onClick={() => cambiar(u, u.estado === "activo" ? "suspendido" : "activo")}
                            >
                              {accion}
                            </Button>
                          )}
                        </div>
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
          <Paginas actual={data.meta.current_page} ultima={data.meta.last_page} ir={(n) => filtros.cambiar({ page: String(n) })} />
        </>
      )}
    </div>
  )
}
