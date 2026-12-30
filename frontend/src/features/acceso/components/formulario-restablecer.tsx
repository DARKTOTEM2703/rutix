"use client"

import { CheckCircle2, LockKeyhole } from "lucide-react"
import Link from "next/link"
import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"

import { restablecerContrasena } from "../services/cuenta.service"

export function FormularioRestablecer({ token, email }: { token: string; email: string }) {
  const [listo, setListo] = useState(false)

  return (
    <div className="mx-auto max-w-md py-4">
      <Card className="gap-6 p-7 shadow-md">
        <div className="flex flex-col gap-1.5 text-center">
          <div className="mx-auto mb-1 flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <LockKeyhole aria-hidden="true" className="size-5" />
          </div>
          <h1 className="text-2xl">Nueva contraseña</h1>
          <p className="text-sm text-muted-foreground">Elige una contraseña segura para tu cuenta</p>
        </div>

        {listo ? (
          <div role="status" className="flex flex-col items-center gap-4 rounded-2xl border border-success/30 bg-success/8 p-5 text-center">
            <CheckCircle2 aria-hidden="true" className="size-8 text-success" />
            <p className="font-semibold text-foreground">Tu contraseña se actualizó correctamente.</p>
            <Button asChild className="w-full"><Link href="/entrar">Entrar a mi cuenta</Link></Button>
          </div>
        ) : (
          <Formulario
            boton="Guardar nueva contraseña"
            anchoCompleto
            alEnviar={async (d) => {
              d.set("token", token)
              await restablecerContrasena(d)
              setListo(true)
            }}
          >
            <Campo nombre="email" etiqueta="Correo electrónico" type="email" autoComplete="username" defaultValue={email} required />
            <Campo nombre="password" etiqueta="Contraseña nueva" type="password" autoComplete="new-password" minLength={10} ayuda="Al menos 10 caracteres, con letras y números." required />
            <Campo nombre="password_confirmation" etiqueta="Repite la contraseña" type="password" autoComplete="new-password" required />
          </Formulario>
        )}
      </Card>
    </div>
  )
}
