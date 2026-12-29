"use client"

import Link from "next/link"
import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"

import { restablecerContrasena } from "../services/cuenta.service"

export function FormularioRestablecer({ token, email }: { token: string; email: string }) {
  const [listo, setListo] = useState(false)

  return (
    <Card className="mx-auto max-w-md">
      <h1>Nueva contraseña</h1>
      {listo ? <p role="status">Contraseña actualizada. <Link className="text-primary underline" href="/entrar">Entrar</Link></p> : (
        <Formulario boton="Guardar contraseña" alEnviar={async (d) => {
          d.set("token", token)
          await restablecerContrasena(d)
          setListo(true)
        }}>
          <Campo nombre="email" etiqueta="Correo" type="email" autoComplete="username" defaultValue={email} required />
          <Campo nombre="password" etiqueta="Contraseña nueva" type="password" autoComplete="new-password" minLength={10} ayuda="Al menos 10 caracteres, con letras y números." required />
          <Campo nombre="password_confirmation" etiqueta="Repite la contraseña" type="password" autoComplete="new-password" required />
        </Formulario>
      )}
    </Card>
  )
}
