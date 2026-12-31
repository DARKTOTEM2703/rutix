"use client"

import { NombreMarca } from "@/features/empresa/components/nombre-marca"
import { Package, Truck, UserPlus } from "lucide-react"
import Link from "next/link"
import { useRouter } from "next/navigation"
import { useEffect, useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"
import { cn } from "@/lib/utils"

import { useOlvidarDatos, useSesion } from "../hooks/use-sesion"
import { registrarCuenta } from "../services/cuenta.service"
import { IconoGoogle } from "./formulario-entrar"

export function FormularioRegistro({ inicial }: { inicial: "cliente" | "repartidor" }) {
  const router = useRouter()
  const olvidarDatos = useOlvidarDatos()
  const { usuario, google, recargar } = useSesion()
  const [tipo, setTipo] = useState(inicial)

  useEffect(() => {
    if (usuario) router.replace("/panel")
  }, [usuario, router])

  return (
    <div className="mx-auto max-w-lg py-4">
      <Card className="gap-6 p-7 shadow-md">
        <div className="flex flex-col gap-1.5 text-center">
          <div className="mx-auto mb-1 flex size-11 items-center justify-center rounded-2xl bg-primary/10 text-primary">
            <UserPlus aria-hidden="true" className="size-5" />
          </div>
          <h1 className="text-2xl">Crea tu cuenta en <NombreMarca /></h1>
          <p className="text-sm text-muted-foreground">Elige cómo deseas usar la plataforma</p>
        </div>

        <Formulario
          boton={tipo === "repartidor" ? "Crear cuenta de repartidor" : "Crear cuenta"}
          anchoCompleto
          alEnviar={async (d) => {
            await registrarCuenta(d)
            await olvidarDatos()
            await recargar()
            router.push("/panel")
          }}
        >
          <fieldset className="grid grid-cols-2 gap-3">
            <legend className="sr-only">Quiero</legend>
            {([
              ["cliente", "Enviar paquetes", "Cotiza y rastrea", Package],
              ["repartidor", "Repartir", "Opera con tu vehículo", Truck],
            ] as const).map(([valor, texto, sub, Icono]) => {
              const activo = tipo === valor
              return (
                <label
                  key={valor}
                  className={cn(
                    "flex cursor-pointer flex-col gap-1 rounded-2xl border p-3.5 transition-all",
                    activo
                      ? "border-primary bg-primary/8 ring-2 ring-primary/20"
                      : "hover:border-control hover:bg-muted/40"
                  )}
                >
                  <input
                    type="radio"
                    name="tipo"
                    value={valor}
                    checked={activo}
                    onChange={() => setTipo(valor)}
                    className="sr-only"
                  />
                  <Icono aria-hidden="true" className={cn("size-5", activo ? "text-primary" : "text-muted-foreground")} />
                  <span className="text-sm font-bold text-foreground">{texto}</span>
                  <span className="text-xs text-muted-foreground">{sub}</span>
                </label>
              )
            })}
          </fieldset>

          {google && tipo === "cliente" && (
            <>
              <Button asChild variant="outline" className="w-full">
                <a href="/api/auth/google">
                  <IconoGoogle />
                  Registrarse rápido con Google
                </a>
              </Button>
              <div className="relative flex items-center justify-center">
                <div className="w-full border-t" />
                <span className="bg-card px-3 text-xs font-medium whitespace-nowrap text-muted-foreground">o completa tus datos</span>
                <div className="w-full border-t" />
              </div>
            </>
          )}

          <Campo nombre="name" etiqueta="Nombre completo" placeholder="Ej. Ana López" autoComplete="name" maxLength={100} required />
          <Campo nombre="email" etiqueta="Correo electrónico" type="email" placeholder="nombre@correo.com" autoComplete="username" autoCapitalize="none" spellCheck={false} required />

          {tipo === "repartidor" && (
            <div className="grid gap-4 rounded-2xl border bg-muted/35 p-4 sm:grid-cols-2">
              <div className="sm:col-span-2">
                <Campo nombre="telefono" etiqueta="Teléfono celular" type="tel" placeholder="999 000 0000" autoComplete="tel" maxLength={20} required />
              </div>
              <Campo nombre="vehiculo" etiqueta="Vehículo" placeholder="Ej. Moto 150cc" maxLength={50} required />
              <Campo nombre="placa" etiqueta="Placa" placeholder="ABC-123" maxLength={20} autoCapitalize="characters" required />
            </div>
          )}

          <Campo nombre="password" etiqueta="Contraseña" type="password" autoComplete="new-password" minLength={10} ayuda="Mínimo 10 caracteres, combinando letras y números." required />
          <Campo nombre="password_confirmation" etiqueta="Confirmar contraseña" type="password" autoComplete="new-password" required />
        </Formulario>

        <p className="border-t pt-4 text-center text-sm text-muted-foreground">
          ¿Ya tienes una cuenta?{" "}
          <Link className="font-semibold text-primary hover:underline" href="/entrar">
            Iniciar sesión
          </Link>
        </p>
      </Card>
    </div>
  )
}
