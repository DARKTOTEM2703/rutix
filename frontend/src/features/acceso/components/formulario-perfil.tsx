"use client"

import { KeyRound, UserCircle } from "lucide-react"
import Link from "next/link"

import { Campo, Formulario } from "@/components/common/formulario"
import { Badge } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"

import { useSesion } from "../hooks/use-sesion"
import { actualizarPerfil, cambiarContrasena } from "../services/cuenta.service"

export function FormularioPerfil() {
  const { usuario, recargar } = useSesion()
  if (!usuario) return null
  const repartidor = usuario.rol === "Repartidor"

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1>Mi perfil</h1>
          <p className="text-sm text-muted-foreground">{usuario.email}</p>
        </div>
        <Badge tono="marca">{usuario.rol_etiqueta}</Badge>
      </div>

      <div className="grid items-start gap-6 lg:grid-cols-2">
        <Card>
          <div className="flex items-center gap-2.5">
            <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <UserCircle aria-hidden="true" className="size-4" />
            </span>
            <h2 className="text-base">Datos personales</h2>
          </div>
          <Formulario
            boton="Guardar cambios"
            alEnviar={async (d) => {
              await actualizarPerfil(d)
              await recargar()
              return "Datos guardados."
            }}
          >
            {repartidor ? (
              <Campo nombre="telefono" etiqueta="Teléfono" type="tel" autoComplete="tel" defaultValue={usuario.telefono ?? ""} maxLength={20} required />
            ) : (
              <Campo nombre="name" etiqueta="Nombre completo" autoComplete="name" defaultValue={usuario.nombre} maxLength={100} required />
            )}
          </Formulario>
          {repartidor && (
            <p className="border-t pt-3 text-xs text-muted-foreground">
              Los datos de tu vehículo y documentos se administran en{" "}
              <Link className="font-semibold text-primary hover:underline" href="/expediente">Mi expediente</Link>.
            </p>
          )}
        </Card>

        <Card>
          <div className="flex items-center gap-2.5">
            <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
              <KeyRound aria-hidden="true" className="size-4" />
            </span>
            <h2 className="text-base">Seguridad y contraseña</h2>
          </div>
          {usuario.tiene_contrasena === false ? (
            <p className="rounded-xl bg-muted/50 p-4 text-sm text-muted-foreground">
              Accedes mediante tu cuenta de Google. Si deseas configurar también una contraseña propia, cierra sesión y utiliza «¿Olvidaste tu contraseña?».
            </p>
          ) : (
            <Formulario
              boton="Actualizar contraseña"
              limpiar
              alEnviar={async (d) => {
                await cambiarContrasena(d)
                return "Contraseña actualizada. Cerramos tus otras sesiones activas."
              }}
            >
              <input type="email" name="usuario" autoComplete="username" value={usuario.email} readOnly hidden />
              <Campo nombre="password_actual" etiqueta="Contraseña actual" type="password" autoComplete="current-password" required />
              <Campo nombre="password" etiqueta="Contraseña nueva" type="password" autoComplete="new-password" minLength={10} ayuda="Al menos 10 caracteres, con letras y números." required />
              <Campo nombre="password_confirmation" etiqueta="Repite la contraseña" type="password" autoComplete="new-password" required />
            </Formulario>
          )}
        </Card>
      </div>
    </div>
  )
}
