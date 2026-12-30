"use client"

import useSWR from "swr"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { api } from "@/lib/api"
import { reducirImagen } from "@/lib/imagen"

import { guardarEmpresa } from "../services/empresa.service"
import type { Ajustes } from "../types"

const paquetes = { documento: "Documento", paquete_pequeno: "Paquete pequeño", paquete_mediano: "Paquete mediano", paquete_grande: "Paquete grande", carga_voluminosa: "Carga voluminosa" }

export function FormularioEmpresa() {
  const { recargar } = useSesion()
  const { data, error, mutate } = useSWR<Ajustes>("/api/empresa", api, { revalidateOnFocus: false })

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />
  const t = data.tarifas
  const dinero = [["base", "Cargo base (MXN)"], ["por_km", "Por kilómetro (MXN)"], ["por_kg", "Por kilo (MXN)"], ["seguro", "Seguro (% del valor declarado)"], ["urgente", "Recargo urgente (%)"]] as const

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1>Mi empresa</h1>
        <p className="text-sm text-muted-foreground">Así te ven tus clientes y así se calculan sus envíos. Los envíos ya registrados conservan su precio.</p>
      </div>
      <Formulario boton="Guardar empresa" alEnviar={async (d) => {
        const logo = d.get("logo")
        if (logo instanceof File && logo.size === 0) d.delete("logo")
        // PNG conserva la transparencia; el resto se reduce como cualquier foto.
        else if (logo instanceof File && logo.type !== "image/png") d.set("logo", await reducirImagen(logo))
        await guardarEmpresa(d)
        await Promise.all([mutate(), recargar()])
        return "Cambios guardados."
      }}>
        <div className="grid items-start gap-6 lg:grid-cols-2">
          <Card><h2>Identidad</h2>
            <Campo nombre="nombre" etiqueta="Nombre de la empresa" defaultValue={data.nombre} maxLength={100} autoComplete="organization" required />
            <Campo nombre="correo" etiqueta="Correo de contacto" type="email" defaultValue={data.correo ?? ""} maxLength={255} autoComplete="email" ayuda="Las respuestas de tus clientes llegan aquí." />
            {/* Requiere pasar por la API, así que no usa el optimizador de imágenes. */}
            {/* eslint-disable-next-line @next/next/no-img-element */}
            {data.logo && <img src={data.logo} alt="Logo actual" className="h-12 w-auto self-start rounded-md bg-white p-1" />}
            <Campo nombre="logo" etiqueta="Logo" type="file" accept="image/png,image/jpeg,image/webp" ayuda="PNG, JPG o WebP de hasta 1 MB." />
          </Card>
          <Card><h2>Tarifas</h2>
            {dinero.map(([clave, etiqueta]) => (
              <Campo key={clave} nombre={`tarifas[${clave}]`} etiqueta={etiqueta} type="number" min="0" step="0.01" defaultValue={t[clave]} required />
            ))}
            <fieldset className="flex flex-col gap-4"><legend className="mb-2 font-medium">Multiplicador del peso según el paquete</legend>
              {Object.entries(paquetes).map(([clave, etiqueta]) => (
                <Campo key={clave} nombre={`tarifas[factores][${clave}]`} etiqueta={etiqueta} type="number" min="0.1" max="20" step="0.01" defaultValue={t.factores[clave]} required />
              ))}
            </fieldset>
          </Card>
        </div>
      </Formulario>
    </div>
  )
}
