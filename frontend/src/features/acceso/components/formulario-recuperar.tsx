"use client"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"

import { solicitarContrasena } from "../services/cuenta.service"

export function FormularioRecuperar() {
  return (
    <Card className="mx-auto max-w-md">
      <h1>Recuperar contraseña</h1>
      <Formulario boton="Enviar enlace" alEnviar={async (d) => (await solicitarContrasena(d)).message}>
        <Campo nombre="email" etiqueta="Correo" type="email" autoComplete="username" required />
      </Formulario>
    </Card>
  )
}
