"use client"

import { NombreMarca } from "@/features/empresa/components/nombre-marca"
import { AlertCircle, KeyRound } from "lucide-react"
import Link from "next/link"
import { useRouter } from "next/navigation"
import { useEffect } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"

import { useOlvidarDatos, useSesion } from "../hooks/use-sesion"
import { iniciarSesion } from "../services/sesion.service"

export function IconoGoogle() {
  return (
    <svg aria-hidden="true" viewBox="0 0 24 24" className="size-4 shrink-0">
      <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.19-2.27H12v4.51h6.47c-.29 1.48-1.14 2.73-2.4 3.58v3h3.86c2.26-2.09 3.56-5.17 3.56-8.82Z" />
      <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.86-3c-1.08.72-2.45 1.16-4.07 1.16-3.13 0-5.78-2.11-6.73-4.96H1.29v3.09C3.26 21.3 7.31 24 12 24Z" />
      <path fill="#FBBC05" d="M5.27 14.29c-.25-.72-.38-1.49-.38-2.29s.13-1.57.38-2.29V6.62H1.29a11.99 11.99 0 0 0 0 10.76l3.98-3.09Z" />
      <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.98 3.09c.95-2.85 3.6-4.96 6.73-4.96Z" />
    </svg>
  )
}

export function FormularioEntrar({ aviso, volver }: { aviso?: string; volver?: string }) {
  const router = useRouter()
  const olvidarDatos = useOlvidarDatos()
  const { usuario, google, recargar } = useSesion()

  useEffect(() => {
    if (!usuario) return
    // Navegación completa: el enlace lo atiende la API, no una página.
    if (volver) window.location.assign(volver)
    else router.replace("/panel")
  }, [usuario, volver, router])

  return (
    <div className="mx-auto max-w-md py-4">
      <Card className="gap-6 p-7 shadow-md">
        <div className="flex flex-col gap-1.5 text-center">
          <div className="mx-auto mb-1 flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <KeyRound aria-hidden="true" className="size-5" />
          </div>
          <h1 className="text-2xl">Bienvenido de nuevo</h1>
          <p className="text-sm text-muted-foreground">Ingresa a tu cuenta de <NombreMarca /> para gestionar tus envíos</p>
        </div>

        {aviso && (
          <div role="alert" className="flex items-start gap-2.5 rounded-xl border border-destructive/30 bg-destructive/8 px-3.5 py-3 text-sm font-medium text-destructive">
            <AlertCircle aria-hidden="true" className="mt-0.5 size-4 shrink-0" />
            <span>{aviso}</span>
          </div>
        )}

        {google && (
          <>
            <Button asChild variant="outline" className="w-full">
              <a href="/api/auth/google">
                <IconoGoogle />
                Continuar con Google
              </a>
            </Button>
            <div className="relative flex items-center justify-center">
              <div className="w-full border-t" />
              <span className="bg-card px-3 text-xs font-medium whitespace-nowrap text-muted-foreground">o entra con tu correo</span>
              <div className="w-full border-t" />
            </div>
          </>
        )}

        <Formulario
          boton="Iniciar sesión"
          anchoCompleto
          alEnviar={async (d) => {
            await iniciarSesion(d)
            await olvidarDatos()
            await recargar()
            if (!volver) router.push("/panel")
          }}
        >
          <Campo nombre="email" etiqueta="Correo electrónico" type="email" placeholder="nombre@correo.com" autoComplete="username" autoCapitalize="none" spellCheck={false} required />
          <Campo nombre="password" etiqueta="Contraseña" type="password" placeholder="••••••••••" autoComplete="current-password" required />
        </Formulario>

        <div className="flex flex-wrap items-center justify-between gap-3 border-t pt-4 text-sm">
          <Link className="font-medium text-muted-foreground hover:text-foreground" href="/recuperar">
            ¿Olvidaste tu contraseña?
          </Link>
          <Link className="font-semibold text-primary hover:underline" href="/registro">
            Crear cuenta
          </Link>
        </div>
      </Card>
    </div>
  )
}
