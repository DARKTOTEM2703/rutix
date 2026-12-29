"use client"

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
}

/** Envía, muestra errores por campo y lleva el foco al primero. */
export function Formulario({ alEnviar, boton, children, extra, limpiar, className }: Props) {
  const ref = useRef<HTMLFormElement>(null)
  const [errores, setErrores] = useState<Record<string, string[]>>({})
  const [mensaje, setMensaje] = useState<{ texto: string; error: boolean } | null>(null)
  const [enviando, setEnviando] = useState(false)

  return (
    <form
      ref={ref}
      className={cn("flex flex-col gap-5", className)}
      onSubmit={async (e) => {
        e.preventDefault()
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
          setEnviando(false)
        }
      }}
    >
      <Errores value={errores}>{children}</Errores>
      {mensaje && <p role={mensaje.error ? "alert" : "status"} className={mensaje.error ? "text-destructive" : "text-success"}>{mensaje.texto}</p>}
      <div className="flex flex-wrap gap-3">
        <Button type="submit" disabled={enviando}>{enviando ? "Enviando…" : boton}</Button>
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
      <label htmlFor={nombre} className="font-medium">{etiqueta}{requerido && <span aria-hidden="true"> *</span>}</label>
      {control}
      {ayuda && <span id={`${nombre}-ayuda`} className="text-sm text-muted-foreground">{ayuda}</span>}
      {error && <span id={`${nombre}-error`} className="text-sm text-destructive">{error}</span>}
    </div>
  )
  return { envolver, comun: { id: nombre, name: nombre, className: "control", required: requerido, "aria-describedby": describe, "aria-invalid": error ? true : undefined } }
}

export function Campo({ nombre, etiqueta, ayuda, required, ...props }: CampoProps & ComponentProps<"input">) {
  const { envolver, comun } = useCampo({ nombre, etiqueta, ayuda }, required)
  return envolver(<input {...comun} {...props} />)
}

export function Area({ nombre, etiqueta, ayuda, required, ...props }: CampoProps & ComponentProps<"textarea">) {
  const { envolver, comun } = useCampo({ nombre, etiqueta, ayuda }, required)
  return envolver(<textarea rows={3} {...comun} {...props} />)
}

export function Opciones({ nombre, etiqueta, ayuda, required, children, ...props }: CampoProps & ComponentProps<"select">) {
  const { envolver, comun } = useCampo({ nombre, etiqueta, ayuda }, required)
  return envolver(<select {...comun} {...props}>{children}</select>)
}

export function Casilla({ nombre, etiqueta, required, ...props }: CampoProps & ComponentProps<"input">) {
  const error = use(Errores)[nombre]?.[0]
  return (
    <div>
      <div className="flex min-h-11 items-center gap-3">
        <input type="checkbox" id={nombre} name={nombre} value="1" className="size-5 shrink-0" required={required}
          aria-describedby={error ? `${nombre}-error` : undefined} aria-invalid={error ? true : undefined} {...props} />
        <label htmlFor={nombre}>{etiqueta}{required && <span aria-hidden="true"> *</span>}</label>
      </div>
      {error && <span id={`${nombre}-error`} className="text-sm text-destructive">{error}</span>}
    </div>
  )
}
