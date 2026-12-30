"use client"

import { NombreMarca } from "@/features/empresa/components/nombre-marca"
import { Bot, Sparkles } from "lucide-react"
import { useState } from "react"

import { Campo, Formulario } from "@/components/common/formulario"
import { Badge } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { cn } from "@/lib/utils"

import { type Mensaje, preguntar } from "../services/asistente.service"

const sugerencias = [
  "¿Cómo funciona el PIN de entrega?",
  "¿Qué incluye el seguro de envío?",
  "¿Qué requisitos piden para repartidor?",
]

export function ChatAsistente() {
  const { asistente } = useSesion()
  const [mensajes, setMensajes] = useState<Mensaje[]>([])
  const [cargandoChip, setCargandoChip] = useState(false)
  if (!asistente) return null

  const enviarTexto = async (texto: string) => {
    const { respuesta } = await preguntar(texto, mensajes)
    setMensajes((prev) => [...prev, { rol: "persona", texto }, { rol: "asistente", texto: respuesta }])
  }

  return (
    <Card aria-labelledby="asistente" className="border-primary/15 shadow-sm">
      <div className="flex items-start justify-between gap-3 border-b pb-4">
        <div className="flex items-center gap-3">
          <div className="flex size-10 shrink-0 items-center justify-center rounded-xl bg-primary text-primary-foreground">
            <Bot aria-hidden="true" className="size-5" />
          </div>
          <div>
            <h2 id="asistente" className="text-base font-bold">Asistente <NombreMarca /></h2>
            <p className="text-xs text-muted-foreground">Respuestas inmediatas sobre envíos y rastreo</p>
          </div>
        </div>
        <Badge tono="marca"><Sparkles aria-hidden="true" className="size-3" />IA</Badge>
      </div>

      <p className="rounded-xl bg-muted/50 px-3.5 py-2.5 text-xs text-muted-foreground">
        Puede cometer errores. Por tu seguridad, nunca compartas contraseñas, tu PIN de entrega ni números de tarjeta.
      </p>

      {mensajes.length === 0 ? (
        <div className="flex flex-col gap-2">
          <span className="text-xs font-medium text-muted-foreground">Sugerencias rápidas:</span>
          <div className="flex flex-wrap gap-2">
            {sugerencias.map((s) => (
              <button
                key={s}
                type="button"
                disabled={cargandoChip}
                onClick={async () => {
                  setCargandoChip(true)
                  try { await enviarTexto(s) } catch { /* el formulario permite reintentar */ } finally { setCargandoChip(false) }
                }}
                className="cursor-pointer rounded-xl border bg-muted/40 px-3 py-1.5 text-left text-xs font-medium text-foreground transition-colors hover:border-primary/40 hover:bg-primary/8 disabled:opacity-50"
              >
                {s}
              </button>
            ))}
          </div>
        </div>
      ) : (
        <div role="log" aria-label="Conversación" className="flex max-h-80 flex-col gap-3 overflow-y-auto pr-1">
          {mensajes.map((m, i) => (
            <p
              key={i}
              className={cn(
                "max-w-[85%] rounded-2xl px-4 py-2.5 text-sm leading-relaxed whitespace-pre-wrap break-words",
                m.rol === "persona"
                  ? "self-end rounded-br-sm bg-primary text-primary-foreground"
                  : "self-start rounded-bl-sm border bg-muted/60 text-foreground"
              )}
            >
              <span className="sr-only">{m.rol === "persona" ? "Tú: " : "Asistente: "}</span>
              {m.texto}
            </p>
          ))}
        </div>
      )}

      <Formulario
        boton="Enviar pregunta"
        anchoCompleto
        limpiar
        alEnviar={async (d) => {
          const texto = String(d.get("mensaje")).trim()
          await enviarTexto(texto)
        }}
      >
        <Campo nombre="mensaje" etiqueta="Tu pregunta" placeholder="Escribe tu duda o número de rastreo…" maxLength={500} autoComplete="off" enterKeyHint="send" required />
      </Formulario>
    </Card>
  )
}
