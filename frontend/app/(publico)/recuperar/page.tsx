"use client"

import { Campo, Formulario } from "@/components/formulario"
import { Card } from "@/components/ui/card"
import { api } from "@/lib/api"

export default function Pagina() {
  return (
    <Card className="mx-auto max-w-md">
      <h1>Recuperar contraseña</h1>
      <Formulario boton="Enviar enlace" alEnviar={async (d) =>
        (await api<{ message: string }>("/api/contrasena/olvidada", { metodo: "POST", datos: d })).message}>
        <Campo nombre="email" etiqueta="Correo" type="email" autoComplete="username" required />
      </Formulario>
    </Card>
  )
}
