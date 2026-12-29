"use client"

import { useRouter } from "next/navigation"
import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"

import { useSesion } from "../hooks/use-sesion"
import { registrarCuenta } from "../services/cuenta.service"

export function FormularioRegistro({ inicial }: { inicial: "cliente" | "repartidor" }) {
  const router = useRouter()
  const { recargar } = useSesion()
  const [tipo, setTipo] = useState(inicial)

  return (
    <Card className="mx-auto max-w-md">
      <h1>Crear cuenta</h1>
      <Formulario boton="Crear cuenta" alEnviar={async (d) => {
        await registrarCuenta(d)
        await recargar()
        router.push("/panel")
      }}>
        <fieldset className="flex flex-wrap gap-x-6">
          <legend className="font-medium">Quiero</legend>
          {([["cliente", "Enviar paquetes"], ["repartidor", "Repartir"]] as const).map(([valor, texto]) => (
            <label key={valor} className="flex min-h-11 items-center gap-2">
              <input type="radio" name="tipo" value={valor} checked={tipo === valor} onChange={() => setTipo(valor)} className="size-5" />{texto}
            </label>
          ))}
        </fieldset>
        <Campo nombre="name" etiqueta="Nombre completo" autoComplete="name" maxLength={100} required />
        <Campo nombre="email" etiqueta="Correo" type="email" autoComplete="username" autoCapitalize="none" spellCheck={false} required />
        {tipo === "repartidor" && <>
          <Campo nombre="telefono" etiqueta="Teléfono" type="tel" autoComplete="tel" maxLength={20} required />
          <Campo nombre="vehiculo" etiqueta="Vehículo" maxLength={50} required />
          <Campo nombre="placa" etiqueta="Placa" maxLength={20} autoCapitalize="characters" required />
        </>}
        <Campo nombre="password" etiqueta="Contraseña" type="password" autoComplete="new-password" minLength={10} ayuda="Al menos 10 caracteres, con letras y números." required />
        <Campo nombre="password_confirmation" etiqueta="Repite la contraseña" type="password" autoComplete="new-password" required />
      </Formulario>
    </Card>
  )
}
