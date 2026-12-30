"use client"

import { AlertTriangle, ArrowLeft, CheckCircle2, FileX2, RotateCcw } from "lucide-react"
import Link from "next/link"
import { useParams } from "next/navigation"

import { Cargando, Fallo, Vacio } from "@/components/common/estado-carga"
import { Area, Formulario } from "@/components/common/formulario"
import { Badge, tonoEstadoCuenta } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"
import { cambiarEstadoUsuario } from "@/features/usuarios/services/usuario.service"

import { useExpediente } from "../hooks/use-expediente"
import { devolverExpediente } from "../services/expediente.service"
import { DatosExpediente } from "./datos-expediente"

export function RevisionExpediente() {
  const { id } = useParams<{ id: string }>()
  const { data, error, mutate } = useExpediente(id)

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  const { usuario: u, expediente: e } = data
  const porRevisar = u.estado === "pendiente" && e && !e.motivo_devolucion

  return (
    <div className="flex flex-col gap-6">
      <div>
        <Link className="mb-3 inline-flex items-center gap-1.5 text-sm font-medium text-muted-foreground hover:text-foreground" href="/cuentas">
          <ArrowLeft aria-hidden="true" className="size-4" />
          Volver a cuentas
        </Link>
        <div className="flex flex-wrap items-center gap-3">
          <h1>{u.nombre}</h1>
          <Badge tono={tonoEstadoCuenta(u.estado)} punto className="capitalize">
            <span role="status">{u.estado === "activo" ? "activa" : u.estado}</span>
          </Badge>
        </div>
        <p className="mt-1 text-sm text-muted-foreground">{u.email} · {u.telefono}</p>
      </div>

      {!e ? (
        <Vacio
          icono={<FileX2 aria-hidden="true" className="size-6" />}
          titulo="Todavía no envía su expediente"
          detalle="Cuando el repartidor suba sus datos y fotografías aparecerán aquí para revisión."
        />
      ) : (
        <>
          {e.motivo_devolucion && (
            <div className="flex items-start gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/8 p-4 text-sm">
              <AlertTriangle aria-hidden="true" className="mt-0.5 size-5 shrink-0 text-amber-600 dark:text-amber-400" />
              <p><strong>Devuelto para corregir:</strong> {e.motivo_devolucion}</p>
            </div>
          )}

          <DatosExpediente expediente={e} />

          {(porRevisar || u.estado === "activo") && (
            <div className="grid items-start gap-6 lg:grid-cols-2">
              {porRevisar && (
                <Card>
                  <div className="flex items-center gap-2.5">
                    <span className="flex size-8 items-center justify-center rounded-lg bg-emerald-500/12 text-emerald-600">
                      <CheckCircle2 aria-hidden="true" className="size-4" />
                    </span>
                    <h2 className="text-base">Aprobar repartidor</h2>
                  </div>
                  <p className="text-sm text-muted-foreground">Su cuenta pasará a estado activo y podrá recibir asignaciones de ruta.</p>
                  <Formulario
                    boton="Aprobar expediente"
                    anchoCompleto
                    alEnviar={async () => {
                      await cambiarEstadoUsuario(u.id, "activo", e.enviado_en)
                      await mutate()
                    }}
                  />
                </Card>
              )}

              <Card>
                <div className="flex items-center gap-2.5">
                  <span className="flex size-8 items-center justify-center rounded-lg bg-amber-500/12 text-amber-600">
                    <RotateCcw aria-hidden="true" className="size-4" />
                  </span>
                  <h2 className="text-base">Solicitar corrección</h2>
                </div>
                <Formulario
                  boton="Devolver expediente"
                  anchoCompleto
                  alEnviar={async (d) => {
                    await devolverExpediente(id, d)
                    await mutate()
                  }}
                >
                  <Area
                    nombre="motivo"
                    etiqueta="Indicaciones para el repartidor"
                    ayuda={`Se envía notificación por correo.${u.estado === "activo" ? " Su cuenta quedará pausada hasta nueva aprobación." : ""}`}
                    maxLength={500}
                    required
                  />
                </Formulario>
              </Card>
            </div>
          )}
        </>
      )}
    </div>
  )
}
