"use client"

import { AlertCircle, CheckCircle2, Loader2 } from "lucide-react"
import { createContext, use, useRef, useState, type ComponentProps, type ReactNode } from "react"

import { Button } from "@/components/ui/button"
import { ErrorApi } from "@/lib/api"
import { cn } from "@/lib/utils"

const Errores = createContext<Record<string, string[]>>({})

type Props = {
  alEnviar: (datos: FormData, boton: string | null) => Promise<string | void>
  boton: string
  children?: ReactNode
  extra?: ReactNode
  limpiar?: boolean
  className?: string
  anchoCompleto?: boolean
}

/** Envía, muestra errores por campo y lleva el foco al primero. */
export function Formulario({ alEnviar, boton, children, extra, limpiar, className, anchoCompleto }: Props) {
  const ref = useRef<HTMLFormElement>(null)
  const [errores, setErrores] = useState<Record<string, string[]>>({})
  const [mensaje, setMensaje] = useState<{ texto: string; error: boolean } | null>(null)
  const [enviando, setEnviando] = useState(false)
  // Un segundo botón de envío (p. ej. «Calcular costo») no debe lanzar otra petición ni liberar el primero.
  const ocupado = useRef(false)

  return (
    <form
      ref={ref}
      className={cn("flex flex-col gap-5", className)}
      onSubmit={async (e) => {
        e.preventDefault()
        if (ocupado.current) return
        ocupado.current = true
        const pulsado = (e.nativeEvent as SubmitEvent).submitter?.getAttribute("value") ?? null
        setEnviando(true)
        setErrores({})
        setMensaje(null)
        try {
          const texto = await alEnviar(new FormData(e.currentTarget), pulsado)
          if (texto) setMensaje({ texto, error: false })
          if (limpiar) ref.current?.reset()
        } catch (fallo) {
          const f = fallo instanceof ErrorApi ? fallo : new ErrorApi(0, "Ocurrió un error inesperado.")
          setErrores(f.campos)
          const primero = Object.keys(f.campos)[0]
          const campo = primero ? ref.current?.elements.namedItem(primero) : null
          if (campo instanceof HTMLElement) campo.focus()
          else setMensaje({ texto: f.message, error: true })
        } finally {
          ocupado.current = false
          setEnviando(false)
        }
      }}
    >
      <Errores value={errores}>{children}</Errores>
      {mensaje && (
        <div
          role={mensaje.error ? "alert" : "status"}
          className={cn(
            "flex items-start gap-2.5 rounded-xl border px-3.5 py-3 text-sm font-medium",
            mensaje.error
              ? "border-destructive/30 bg-destructive/8 text-destructive"
              : "border-success/30 bg-success/8 text-success"
          )}
        >
          {mensaje.error ? <AlertCircle className="mt-0.5 size-4 shrink-0" /> : <CheckCircle2 className="mt-0.5 size-4 shrink-0" />}
          <span>{mensaje.texto}</span>
        </div>
      )}
      <div className="flex flex-wrap items-center gap-3">
        <Button type="submit" disabled={enviando} className={cn(anchoCompleto && "w-full")}>
          {enviando && <Loader2 className="animate-spin" />}
          {enviando ? "Procesando…" : boton}
        </Button>
        {extra}
      </div>
    </form>
  )
}

type CampoProps = { nombre: string; etiqueta: string; ayuda?: string }

function useCampo({ nombre, etiqueta, ayuda }: CampoProps, requerido?: boolean) {
  const error = use(Errores)[nombre]?.[0]
  const describe = [ayuda && `${nombre}-ayuda`, error && `${nombre}-error`].filter(Boolean).join(" ") || undefined
  const envolver = (control: ReactNode) => (
    <div className="flex flex-col gap-1.5">
      <label htmlFor={nombre} className="text-sm font-medium text-foreground">
        {etiqueta}
        {requerido && <span aria-hidden="true" className="text-destructive"> *</span>}
      </label>
      {control}
      {ayuda && <span id={`${nombre}-ayuda`} className="text-xs text-muted-foreground">{ayuda}</span>}
      {error && <span id={`${nombre}-error`} className="text-xs font-medium text-destructive">{error}</span>}
    </div>
  )
  return { envolver, comun: { id: nombre, name: nombre, className: "control", required: requerido, "aria-describedby": describe, "aria-invalid": error ? true : undefined } }
}

export function Campo({ nombre, etiqueta, ayuda, required, className, ...props }: CampoProps & ComponentProps<"input">) {
  const { envolver, comun } = useCampo({ nombre, etiqueta, ayuda }, required)
  return envolver(<input {...comun} {...props} className={cn(comun.className, className)} />)
}

export function Area({ nombre, etiqueta, ayuda, required, className, ...props }: CampoProps & ComponentProps<"textarea">) {
  const { envolver, comun } = useCampo({ nombre, etiqueta, ayuda }, required)
  return envolver(<textarea rows={3} {...comun} {...props} className={cn(comun.className, className)} />)
}

export function Opciones({ nombre, etiqueta, ayuda, required, children, className, ...props }: CampoProps & ComponentProps<"select">) {
  const { envolver, comun } = useCampo({ nombre, etiqueta, ayuda }, required)
  return envolver(<select {...comun} {...props} className={cn(comun.className, className)}>{children}</select>)
}

export function Casilla({ nombre, etiqueta, required, ...props }: CampoProps & ComponentProps<"input">) {
  const error = use(Errores)[nombre]?.[0]
  return (
    <div>
      <label htmlFor={nombre} className="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl px-2 py-1.5 transition-colors hover:bg-muted/50">
        <input
          type="checkbox"
          id={nombre}
          name={nombre}
          value="1"
          className="size-4.5 shrink-0 rounded border-control accent-primary"
          required={required}
          aria-describedby={error ? `${nombre}-error` : undefined}
          aria-invalid={error ? true : undefined}
          {...props}
        />
        <span className="text-sm font-medium">{etiqueta}{required && <span aria-hidden="true" className="text-destructive"> *</span>}</span>
      </label>
      {error && <span id={`${nombre}-error`} className="px-2 text-xs font-medium text-destructive">{error}</span>}
    </div>
  )
}
