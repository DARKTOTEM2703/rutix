import * as React from "react"
import { cva, type VariantProps } from "class-variance-authority"

import { cn } from "@/lib/utils"

const badgeVariants = cva(
  "inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold tracking-tight ring-1 ring-inset",
  {
    variants: {
      tono: {
        neutral: "bg-muted text-muted-foreground ring-border",
        info: "bg-blue-500/12 text-blue-700 ring-blue-500/25 dark:text-blue-300",
        exito: "bg-emerald-500/12 text-emerald-700 ring-emerald-500/25 dark:text-emerald-300",
        aviso: "bg-amber-500/12 text-amber-800 ring-amber-500/25 dark:text-amber-300",
        peligro: "bg-rose-500/12 text-rose-700 ring-rose-500/25 dark:text-rose-300",
        marca: "bg-primary/10 text-primary ring-primary/20",
      },
    },
    defaultVariants: { tono: "neutral" },
  }
)

export function Badge({
  className,
  tono,
  punto = false,
  children,
  ...props
}: React.ComponentProps<"span"> & VariantProps<typeof badgeVariants> & { punto?: boolean }) {
  return (
    <span className={cn(badgeVariants({ tono }), className)} {...props}>
      {punto && <span aria-hidden="true" className="size-1.5 rounded-full bg-current" />}
      {children}
    </span>
  )
}

export function tonoEstadoEnvio(estado: string): NonNullable<VariantProps<typeof badgeVariants>["tono"]> {
  switch (estado) {
    case "entregado":
      return "exito"
    case "en_transito":
    case "en_ruta":
    case "cargado_camion":
      return "info"
    case "procesando":
    case "recibido_bodega":
      return "aviso"
    case "intento_fallido":
    case "cancelado":
      return "peligro"
    default:
      return "neutral"
  }
}

export function tonoEstadoPago(estado: string): NonNullable<VariantProps<typeof badgeVariants>["tono"]> {
  switch (estado) {
    case "pagado":
      return "exito"
    case "pendiente":
    case "por_reembolsar":
      return "aviso"
    case "fallido":
      return "peligro"
    default:
      return "neutral"
  }
}

export function tonoEstadoCuenta(estado: string): NonNullable<VariantProps<typeof badgeVariants>["tono"]> {
  switch (estado) {
    case "activo":
      return "exito"
    case "pendiente":
      return "aviso"
    case "suspendido":
      return "peligro"
    default:
      return "neutral"
  }
}
