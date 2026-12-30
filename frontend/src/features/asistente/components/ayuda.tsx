"use client"

import { ChevronDown, HelpCircle } from "lucide-react"

import { useMarca } from "@/features/empresa/hooks/use-marca"

import { ChatAsistente } from "./chat-asistente"

const preguntas = (seguro: number, urgente: number) => [
  ["¿Cómo registro un envío?", "Crea tu cuenta, confirma tu correo y entra a «Nuevo envío». Con «Calcular costo» ves el precio antes de confirmar."],
  ["¿Cómo se calcula el costo?", "Depende de la distancia, el peso y el tipo de paquete. El seguro suma " + seguro + "% del valor declarado y lo urgente cuesta " + urgente + "% más."],
  ["¿Cómo pago?", "Con tarjeta desde el detalle del envío. También puedes pagar en efectivo o por transferencia con nuestro personal."],
  ["¿Dónde va mi paquete?", "Escribe tu número de rastreo en la página de inicio. No necesitas una cuenta."],
  ["¿Qué es el PIN de entrega?", "Son 6 dígitos que llegan al correo de quien recibe cuando el paquete sale a entrega. Dáselo al repartidor solo cuando tengas el paquete en tus manos."],
  ["No me llegó el PIN", "Revisa el correo no deseado y confirma que el correo de quien recibe esté bien escrito. Si no aparece, el repartidor puede registrar un intento fallido; al volver a salir se genera otro PIN."],
  ["¿Cómo me registro como repartidor?", "Elige «Repartir» al crear tu cuenta y completa tu expediente con fotos y licencia vigente. Un administrador lo revisa antes de activarte."],
  ["Olvidé mi contraseña", "En la pantalla de entrar, usa «¿Olvidaste tu contraseña?». Te enviamos un enlace al correo."],
]

export function Ayuda() {
  const { seguro, urgente } = useMarca()

  return (
    <div className="flex flex-col gap-8">
      <div className="flex flex-col gap-2">
        <div className="inline-flex items-center gap-2 text-xs font-bold tracking-wider text-primary uppercase">
          <HelpCircle aria-hidden="true" className="size-4" />
          Soporte y orientación
        </div>
        <h1>Centro de ayuda</h1>
        <p className="max-w-2xl text-muted-foreground">
          Resuelve dudas frecuentes sobre tarifas, pagos, rastreo y entregas con PIN, o conversa directamente con nuestro asistente inteligente.
        </p>
      </div>

      <div className="grid items-start gap-8 lg:grid-cols-[1.1fr_0.9fr]">
        <section aria-labelledby="faq-titulo" className="overflow-hidden rounded-2xl border bg-card shadow-xs">
          <h2 id="faq-titulo" className="border-b bg-muted/40 px-5 py-3.5 text-xs font-bold tracking-wider text-muted-foreground uppercase">
            Preguntas frecuentes
          </h2>
          <div className="divide-y">
            {preguntas(seguro, urgente).map(([pregunta, respuesta]) => (
              <details key={pregunta} className="group">
                <summary className="flex min-h-13 cursor-pointer list-none items-center justify-between gap-4 px-5 py-3.5 text-sm font-semibold transition-colors hover:bg-muted/40 [&::-webkit-details-marker]:hidden">
                  <span>{pregunta}</span>
                  <ChevronDown aria-hidden="true" className="size-4 shrink-0 text-muted-foreground transition-transform duration-200 group-open:rotate-180" />
                </summary>
                <p className="max-w-prose px-5 pb-4 text-sm leading-relaxed text-muted-foreground">{respuesta}</p>
              </details>
            ))}
          </div>
        </section>

        <ChatAsistente />
      </div>
    </div>
  )
}
