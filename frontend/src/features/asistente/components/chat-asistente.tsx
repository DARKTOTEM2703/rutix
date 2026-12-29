"use client"

import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Card } from "@/components/ui/card"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { cn } from "@/lib/utils"

import { type Mensaje, preguntar } from "../services/asistente.service"

export function ChatAsistente() {
  const { asistente } = useSesion()
  const [mensajes, setMensajes] = useState<Mensaje[]>([])
  if (!asistente) return null

  return (
    <Card aria-labelledby="asistente">
      <h2 id="asistente">Pregúntale al asistente</h2>
      <p className="text-sm text-muted-foreground">Responde con inteligencia artificial y puede equivocarse. No escribas contraseñas, tu PIN ni datos de tarjeta.</p>
      <div role="log" aria-label="Conversación" className="flex flex-col gap-3">{mensajes.map((m, i) => (
        <p key={i} className={cn("max-w-prose whitespace-pre-wrap break-words rounded-lg px-4 py-2", m.rol === "persona" ? "self-end bg-primary text-primary-foreground" : "self-start bg-muted")}>
          <span className="sr-only">{m.rol === "persona" ? "Tú: " : "Asistente: "}</span>{m.texto}
        </p>
      ))}</div>
      <Formulario boton="Preguntar" limpiar alEnviar={async (d) => {
        const texto = String(d.get("mensaje")).trim()
        const { respuesta } = await preguntar(texto, mensajes)
        setMensajes([...mensajes, { rol: "persona", texto }, { rol: "asistente", texto: respuesta }])
      }}>
        <Campo nombre="mensaje" etiqueta="Tu pregunta" maxLength={500} autoComplete="off" enterKeyHint="send" required />
      </Formulario>
    </Card>
  )
}
