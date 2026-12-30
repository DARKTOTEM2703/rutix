"use client"

import { useRouter } from "next/navigation"
import { useState } from "react"

import { Area, Campo, Casilla, Formulario, Opciones } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { pesos } from "@/lib/formato"
import { reducirImagen } from "@/lib/imagen"

import { cotizarEnvio, crearEnvio } from "../services/envio.service"

const direccion = "Calle, número, colonia, C.P., ciudad y estado."

export function FormularioEnvio() {
  const router = useRouter()
  const [costo, setCosto] = useState<string | null>(null)

  return (
    <>
      <h1>Nuevo envío</h1>
      <Formulario
        boton="Registrar envío"
        extra={<Button type="submit" variant="outline" value="cotizar">Calcular costo</Button>}
        alEnviar={async (d, boton) => {
          const foto = d.get("imagen")
          if (foto instanceof File && foto.size > 0) d.set("imagen", await reducirImagen(foto))
          else d.delete("imagen")
          setCosto(null)
          if (boton === "cotizar") {
            d.delete("imagen")
            const c = await cotizarEnvio(d)
            setCosto(`${pesos(c.costo_centavos)} por ${c.distancia_km} km`)
            return
          }
          const { data } = await crearEnvio(d)
          router.push(`/envios/${data.numero}`)
        }}
      >
        <div className="grid gap-8 lg:grid-cols-2">
          <fieldset className="flex flex-col gap-5"><legend className="mb-4 text-lg font-semibold">Contacto y ruta</legend>
            <Campo nombre="contacto_nombre" etiqueta="Nombre de quien recibe" autoComplete="name" maxLength={255} required />
            <Campo nombre="contacto_email" etiqueta="Correo de quien recibe" type="email" autoComplete="email" ayuda="Aquí llega el PIN de entrega." required />
            <Campo nombre="contacto_telefono" etiqueta="Teléfono" type="tel" autoComplete="tel" maxLength={20} required />
            <Area nombre="origen" etiqueta="Dirección de origen" ayuda={direccion} maxLength={500} required />
            <Area nombre="destino" etiqueta="Dirección de destino" ayuda={direccion} maxLength={500} required />
          </fieldset>
          <fieldset className="flex flex-col gap-5"><legend className="mb-4 text-lg font-semibold">Paquete</legend>
            <Opciones nombre="tipo_paquete" etiqueta="Tipo" defaultValue="" required>
              <option value="" disabled>Elige una opción</option><option value="documento">Documento</option><option value="paquete_pequeno">Paquete pequeño</option>
              <option value="paquete_mediano">Paquete mediano</option><option value="paquete_grande">Paquete grande</option><option value="carga_voluminosa">Carga voluminosa</option>
            </Opciones>
            <Campo nombre="peso_kg" etiqueta="Peso (kg)" type="number" min="0.1" step="0.1" required />
            <Campo nombre="valor_declarado" etiqueta="Valor declarado (MXN)" type="number" min="0" step="0.01" required />
            <Area nombre="descripcion" etiqueta="Contenido" maxLength={1000} required />
            <Campo nombre="fecha_entrega" etiqueta="Fecha de entrega deseada" type="date" />
            <Area nombre="notas" etiqueta="Notas" maxLength={1000} />
            <Campo nombre="imagen" etiqueta="Foto del paquete" type="file" accept="image/jpeg,image/png,image/webp" ayuda="JPG, PNG o WebP." />
            <div><Casilla nombre="asegurado" etiqueta="Asegurar (5% del valor declarado)" /><Casilla nombre="urgente" etiqueta="Urgente (25% adicional)" /></div>
          </fieldset>
        </div>
        <p role="status" className={costo ? "text-lg" : "sr-only"}>{costo && <>Costo estimado: <strong>{costo}</strong></>}</p>
      </Formulario>
    </>
  )
}
