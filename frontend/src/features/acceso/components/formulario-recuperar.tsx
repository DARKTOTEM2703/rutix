"use client"

import { ArrowLeft, Mail } from "lucide-react"
import Link from "next/link"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"

import { solicitarContrasena } from "../services/cuenta.service"

export function FormularioRecuperar() {
  return (
    <div className="mx-auto max-w-md py-4">
      <Card className="gap-6 p-7 shadow-md">
        <div className="flex flex-col gap-1.5 text-center">
          <div className="mx-auto mb-1 flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <Mail aria-hidden="true" className="size-5" />
          </div>
          <h1 className="text-2xl">Recuperar contraseña</h1>
          <p className="text-sm text-muted-foreground">Te enviaremos un enlace seguro para restablecer tu acceso</p>
        </div>

        <Formulario boton="Enviar enlace de recuperación" anchoCompleto alEnviar={async (d) => (await solicitarContrasena(d)).message}>
          <Campo nombre="email" etiqueta="Correo electrónico" type="email" placeholder="nombre@correo.com" autoComplete="username" required />
        </Formulario>

        <div className="border-t pt-4 text-center text-sm">
          <Link className="inline-flex items-center gap-1.5 font-medium text-muted-foreground hover:text-foreground" href="/entrar">
            <ArrowLeft aria-hidden="true" className="size-4" />
            Volver a iniciar sesión
          </Link>
        </div>
      </Card>
    </div>
  )
}
