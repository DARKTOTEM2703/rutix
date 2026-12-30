"use client"

import { useState } from "react"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Campo, Casilla, Formulario, Opciones } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { reducirImagen } from "@/lib/imagen"

import { useMiExpediente } from "../hooks/use-expediente"
import { enviarExpediente } from "../services/expediente.service"
import { DatosExpediente } from "./datos-expediente"

const ligeros = [["moto", "Moto"], ["automovil", "Automóvil"], ["camioneta", "Camioneta 3.5 toneladas"]]
const pesados = [["camion_5t", "Camión 5 toneladas"], ["torton", "Camión Torton"], ["trailer_48", "Tráiler 48 pies"], ["refrigerado", "Camión refrigerado"], ["plataforma", "Plataforma"]]
const licencias = [["A", "Tipo A (particular)"], ["B", "Tipo B (taxi)"], ["C", "Tipo C (camiones pequeños)"], ["D", "Tipo D (autobuses)"], ["E", "Tipo E (camiones pesados)"], ["Federal E", "Federal tipo E (carga)"]]
const fotos = [["foto", "Foto de tu rostro", "user"], ["identificacion", "Identificación oficial", "environment"], ["licencia", "Licencia de conducir", "environment"]] as const

export function FormularioExpediente() {
  const { data, error, mutate } = useMiExpediente()
  const [elegido, setElegido] = useState<string | null>(null)

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  const { usuario, expediente: e } = data
  if (e && (usuario.estado !== "pendiente" || !e.motivo_devolucion)) {
    return (
      <>
        <h1>Mi expediente</h1>
        <p role="status">{usuario.estado === "pendiente" ? "Lo recibimos y está en revisión. Te avisaremos por correo si falta algo." : "Tu expediente está aprobado."}</p>
        <DatosExpediente expediente={e} />
      </>
    )
  }

  const vehiculo = elegido ?? e?.tipo_vehiculo ?? ""
  const pesado = pesados.some(([clave]) => clave === vehiculo)

  return (
    <>
      <h1>Mi expediente</h1>
      {e?.motivo_devolucion
        ? <p role="alert" className="rounded-lg border border-control p-4"><strong>Falta corregir:</strong> {e.motivo_devolucion}</p>
        : <p>Completa estos datos para que un administrador apruebe tu cuenta.</p>}
      <Formulario boton="Enviar expediente" alEnviar={async (d) => {
        for (const [nombre] of fotos) {
          const archivo = d.get(nombre)
          if (!(archivo instanceof File)) continue
          if (archivo.size === 0) d.delete(nombre)
          else d.set(nombre, await reducirImagen(archivo))
        }
        await enviarExpediente(d)
        await mutate()
        window.scrollTo({ top: 0 })
      }}>
        <div className="grid items-start gap-8 lg:grid-cols-2">
          <fieldset className="flex flex-col gap-5"><legend className="mb-4 text-lg font-semibold">Vehículo</legend>
            <Opciones nombre="tipo_vehiculo" etiqueta="Tipo de vehículo" value={vehiculo} onChange={(ev) => setElegido(ev.target.value)} ayuda={pesado ? "Requiere 21 años, licencia E o Federal E y 2 años de experiencia." : undefined} required>
              <option value="" disabled>Elige una opción</option>
              <optgroup label="Ligeros">{ligeros.map(([v, t]) => <option key={v} value={v}>{t}</option>)}</optgroup>
              <optgroup label="Pesados">{pesados.map(([v, t]) => <option key={v} value={v}>{t}</option>)}</optgroup>
            </Opciones>
            <Campo nombre="placa" etiqueta="Placa" defaultValue={usuario.placa ?? ""} maxLength={20} autoComplete="off" autoCapitalize="characters" spellCheck={false} required />
            <Campo nombre="capacidad_toneladas" etiqueta="Capacidad de carga (toneladas)" type="number" min="0.01" max="100" step="0.01" defaultValue={e?.capacidad_toneladas} ayuda="Por ejemplo, 0.02 para 20 kg en moto." required />
          </fieldset>
          <fieldset className="flex flex-col gap-5"><legend className="mb-4 text-lg font-semibold">Conductor</legend>
            <Campo nombre="fecha_nacimiento" etiqueta="Fecha de nacimiento" type="date" autoComplete="bday" defaultValue={e?.fecha_nacimiento} required />
            <Opciones nombre="tipo_licencia" etiqueta="Tipo de licencia" defaultValue={e?.tipo_licencia ?? ""} required>
              <option value="" disabled>Elige una opción</option>{licencias.map(([v, t]) => <option key={v} value={v}>{t}</option>)}
            </Opciones>
            <Campo nombre="num_licencia" etiqueta="Número de licencia" defaultValue={e?.num_licencia} maxLength={30} autoComplete="off" autoCapitalize="characters" autoCorrect="off" spellCheck={false} required />
            <Campo nombre="licencia_vence" etiqueta="Vencimiento de la licencia" type="date" defaultValue={e?.licencia_vence} required />
            <Campo nombre="anos_experiencia" etiqueta="Años de experiencia" type="number" min="0" max="60" step="1" defaultValue={e?.anos_experiencia} required />
          </fieldset>
          <fieldset className="flex flex-col gap-5"><legend className="mb-4 text-lg font-semibold">Fotos</legend>
            {fotos.map(([nombre, etiqueta, camara]) => (
              <Campo key={nombre} nombre={nombre} etiqueta={etiqueta} type="file" accept="image/jpeg,image/png,image/webp" capture={camara} required={!e}
                ayuda={e ? "Ya la tenemos. Elige otra solo si quieres cambiarla." : undefined} />
            ))}
          </fieldset>
          <fieldset><legend className="mb-4 text-lg font-semibold">Declaro que tengo</legend>
            <Casilla nombre="certificacion_medica" etiqueta="Certificado médico vigente" defaultChecked={e?.certificacion_medica} />
            <Casilla nombre="carta_no_antecedentes" etiqueta="Carta de no antecedentes penales" defaultChecked={e?.carta_no_antecedentes} />
            <Casilla nombre="certificacion_carga" etiqueta="Certificación para cargas especiales" defaultChecked={e?.certificacion_carga} />
            <Casilla nombre="conocimiento_rutas" etiqueta="Conocimiento de rutas nacionales" defaultChecked={e?.conocimiento_rutas} />
          </fieldset>
        </div>
        <Card>
          <Casilla nombre="consentimiento" etiqueta="Autorizo que Rutix use estos datos y fotos para revisar mi solicitud de repartidor." required />
        </Card>
      </Formulario>
    </>
  )
}
