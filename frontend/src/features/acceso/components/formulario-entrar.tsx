"use client"

import Link from "next/link"
import { useRouter } from "next/navigation"

import { Campo, Formulario } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"

import { useSesion } from "../hooks/use-sesion"
import { iniciarSesion } from "../services/sesion.service"

export function FormularioEntrar({ aviso }: { aviso?: string }) {
  const router = useRouter()
  const { google, recargar } = useSesion()

  return (
    <Card className="mx-auto max-w-md">
      <h1>Entrar</h1>
      {aviso && <p role="alert" className="text-destructive">{aviso}</p>}
      <Formulario boton="Entrar" alEnviar={async (d) => {
        await iniciarSesion(d)
        await recargar()
        router.push("/panel")
      }}>
        <Campo nombre="email" etiqueta="Correo" type="email" autoComplete="username" autoCapitalize="none" spellCheck={false} required />
        <Campo nombre="password" etiqueta="Contraseña" type="password" autoComplete="current-password" required />
      </Formulario>
      {google && <Button asChild variant="outline"><a href="/api/auth/google">Entrar con Google</a></Button>}
      <p className="flex flex-wrap gap-x-5 gap-y-2">
        <Link className="text-primary underline" href="/recuperar">Olvidé mi contraseña</Link>
        <Link className="text-primary underline" href="/registro">Crear cuenta</Link>
      </p>
    </Card>
  )
}
