"use client"

import Link from "next/link"
import { useParams } from "next/navigation"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Area, Formulario } from "@/components/common/formulario"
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
    <>
      <div>
        <p><Link className="text-primary underline" href="/cuentas">Cuentas</Link></p>
        <h1>{u.nombre}</h1>
        <p className="text-muted-foreground">{u.email}, {u.telefono}. Cuenta <span role="status">{u.estado === "activo" ? "activa" : u.estado}</span>.</p>
      </div>
      {!e ? <p>Todavía no envía su expediente.</p> : <>
        {e.motivo_devolucion && <p className="rounded-lg border border-control p-4"><strong>Devuelto para corregir:</strong> {e.motivo_devolucion}</p>}
        <DatosExpediente expediente={e} />
        {(porRevisar || u.estado === "activo") && <div className="grid items-start gap-6 lg:grid-cols-2">
          {porRevisar && <Card><h2>Aprobar</h2><p>Podrá recibir y operar envíos.</p>
            <Formulario boton="Aprobar repartidor" alEnviar={async () => { await cambiarEstadoUsuario(u.id, "activo", e.enviado_en); await mutate() }} /></Card>}
          <Card><h2>Pedir corrección</h2>
            <Formulario boton="Devolver expediente" alEnviar={async (d) => { await devolverExpediente(id, d); await mutate() }}>
              <Area nombre="motivo" etiqueta="Qué debe corregir" ayuda={`Se envía por correo.${u.estado === "activo" ? " No podrá operar envíos hasta que lo apruebes de nuevo." : ""}`} maxLength={500} required />
            </Formulario></Card>
        </div>}
      </>}
    </>
  )
}
