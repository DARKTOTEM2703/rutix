"use client"

import { Calculator, MapPin, Package } from "lucide-react"
import { useRouter } from "next/navigation"
import { useState } from "react"

import { Area, Campo, Casilla, Formulario, Opciones } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"
import { pesos } from "@/lib/formato"
import { reducirImagen } from "@/lib/imagen"

import { useMarca } from "@/features/empresa/hooks/use-marca"

import { cotizarEnvio, crearEnvio } from "../services/envio.service"

const direccion = "Calle, número, colonia, C.P., ciudad y estado."

export function FormularioEnvio() {
  const router = useRouter()
  const marca = useMarca()
  const [costo, setCosto] = useState<string | null>(null)

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1>Nuevo envío</h1>
        <p className="text-sm text-muted-foreground">Calcula la tarifa exacta por distancia antes de registrar tu paquete</p>
      </div>

      <Formulario
        boton="Confirmar y registrar envío"
        extra={
          <Button type="submit" variant="outline" value="cotizar">
            <Calculator />
            Calcular costo
          </Button>
        }
        alEnviar={async (d, boton) => {
          const foto = d.get("imagen")
          if (foto instanceof File && foto.size > 0) d.set("imagen", await reducirImagen(foto))
          else d.delete("imagen")
          setCosto(null)
          if (boton === "cotizar") {
            d.delete("imagen")
            const c = await cotizarEnvio(d)
            setCosto(`${pesos(c.costo_centavos)} · distancia estimada ${c.distancia_km} km`)
            return
          }
          const { data } = await crearEnvio(d)
          router.push(`/envios/${data.numero}`)
          // El formulario sigue bloqueado hasta salir de la página: otro clic crearía el envío dos veces.
          await new Promise<never>(() => {})
        }}
      >
        <div className="grid items-start gap-6 lg:grid-cols-2">
          <Card>
            <fieldset className="flex flex-col gap-4">
              <legend className="mb-2 flex items-center gap-2 text-base font-bold">
                <MapPin aria-hidden="true" className="size-4 text-primary" />
                Contacto y ruta
              </legend>
              <Campo nombre="contacto_nombre" etiqueta="Nombre de quien recibe" placeholder="Nombre y apellido" autoComplete="name" maxLength={255} required />
              <div className="grid gap-4 sm:grid-cols-2">
                <Campo nombre="contacto_email" etiqueta="Correo de quien recibe" type="email" autoComplete="email" ayuda="Aquí llega el PIN de entrega." required />
                <Campo nombre="contacto_telefono" etiqueta="Teléfono" type="tel" autoComplete="tel" maxLength={20} required />
              </div>
              <Area nombre="origen" etiqueta="Dirección de origen" placeholder="¿Dónde recolectamos o recibimos?" ayuda={direccion} maxLength={500} required />
              <Area nombre="destino" etiqueta="Dirección de destino" placeholder="¿A dónde entregamos?" ayuda={direccion} maxLength={500} required />
            </fieldset>
          </Card>

          <Card>
            <fieldset className="flex flex-col gap-4">
              <legend className="mb-2 flex items-center gap-2 text-base font-bold">
                <Package aria-hidden="true" className="size-4 text-primary" />
                Detalles del paquete
              </legend>
              <Opciones nombre="tipo_paquete" etiqueta="Tipo de carga" defaultValue="" required>
                <option value="" disabled>Elige una opción</option>
                <option value="documento">Documento</option>
                <option value="paquete_pequeno">Paquete pequeño</option>
                <option value="paquete_mediano">Paquete mediano</option>
                <option value="paquete_grande">Paquete grande</option>
                <option value="carga_voluminosa">Carga voluminosa</option>
              </Opciones>
              <div className="grid gap-4 sm:grid-cols-2">
                <Campo nombre="peso_kg" etiqueta="Peso (kg)" type="number" min="0.1" step="0.1" placeholder="1.5" required />
                <Campo nombre="valor_declarado" etiqueta="Valor declarado (MXN)" type="number" min="0" step="0.01" placeholder="500.00" required />
              </div>
              <Area nombre="descripcion" etiqueta="Contenido del paquete" maxLength={1000} required />
              <div className="grid gap-4 sm:grid-cols-2">
                <Campo nombre="fecha_entrega" etiqueta="Entrega deseada" type="date" />
                <Campo nombre="imagen" etiqueta="Foto del paquete" type="file" accept="image/jpeg,image/png,image/webp" ayuda="JPG, PNG o WebP." />
              </div>
              <Area nombre="notas" etiqueta="Instrucciones adicionales" rows={2} maxLength={1000} />
              <div className="rounded-xl border bg-muted/35 p-2">
                <Casilla nombre="asegurado" etiqueta={`Asegurar carga (+${marca.seguro}% del valor declarado)`} />
                <Casilla nombre="urgente" etiqueta={`Prioridad urgente (+${marca.urgente}% adicional)`} />
              </div>
            </fieldset>
          </Card>
        </div>

        <div
          role="status"
          className={
            costo
              ? "flex items-center justify-between gap-3 rounded-2xl border border-primary/30 bg-primary/8 px-5 py-4 text-base"
              : "sr-only"
          }
        >
          {costo && (
            <p>
              Tarifa estimada: <strong className="font-bold text-primary">{costo}</strong>
            </p>
          )}
        </div>
      </Formulario>
    </div>
  )
}
