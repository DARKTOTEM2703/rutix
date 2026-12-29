"use client"

import Link from "next/link"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"

import { useSesion } from "../hooks/use-sesion"
import { actualizarPerfil, cambiarContrasena } from "../services/cuenta.service"

export function FormularioPerfil() {
  const { usuario, recargar } = useSesion()
  if (!usuario) return null
  const repartidor = usuario.rol === "Repartidor"

  return (
    <>
      <div><h1>Mi perfil</h1><p className="text-muted-foreground">{usuario.email}, {usuario.rol_etiqueta}</p></div>
      <div className="grid items-start gap-6 lg:grid-cols-2">
        <Card><h2>Mis datos</h2>
          <Formulario boton="Guardar datos" alEnviar={async (d) => { await actualizarPerfil(d); await recargar(); return "Datos guardados." }}>
            {repartidor
              ? <Campo nombre="telefono" etiqueta="Teléfono" type="tel" autoComplete="tel" defaultValue={usuario.telefono ?? ""} maxLength={20} required />
              : <Campo nombre="name" etiqueta="Nombre completo" autoComplete="name" defaultValue={usuario.nombre} maxLength={100} required />}
          </Formulario>
          {repartidor && <p>Tu vehículo y tus documentos están en <Link className="text-primary underline" href="/expediente">Mi expediente</Link>.</p>}
        </Card>
        <Card><h2>Contraseña</h2>
          {usuario.tiene_contrasena === false
            ? <p>Entras con Google. Si también quieres una contraseña, sal de tu cuenta y usa «Olvidé mi contraseña».</p>
            : <Formulario boton="Cambiar contraseña" limpiar alEnviar={async (d) => { await cambiarContrasena(d); return "Contraseña cambiada. Cerramos tus otras sesiones." }}>
              <input type="email" name="usuario" autoComplete="username" value={usuario.email} readOnly hidden />
              <Campo nombre="password_actual" etiqueta="Contraseña actual" type="password" autoComplete="current-password" required />
              <Campo nombre="password" etiqueta="Contraseña nueva" type="password" autoComplete="new-password" minLength={10} ayuda="Al menos 10 caracteres, con letras y números." required />
              <Campo nombre="password_confirmation" etiqueta="Repite la contraseña" type="password" autoComplete="new-password" required />
            </Formulario>}
        </Card>
      </div>
    </>
  )
}
