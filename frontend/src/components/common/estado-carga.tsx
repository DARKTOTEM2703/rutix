import { AlertTriangle, Inbox, Loader2, RefreshCw } from "lucide-react"
import type { ReactNode } from "react"

import { Button } from "@/components/ui/button"

export function Cargando() {
  return (
    <div role="status" className="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed bg-card/60 py-14 text-muted-foreground">
      <Loader2 aria-hidden="true" className="size-6 animate-spin text-primary" />
      <p className="text-sm font-medium">Cargando información…</p>
    </div>
  )
}

export function Fallo({ error, reintentar }: { error: Error; reintentar: () => void }) {
  return (
    <div role="alert" className="flex flex-col items-start gap-4 rounded-2xl border border-destructive/30 bg-destructive/5 p-6">
      <div className="flex items-center gap-2.5 text-destructive">
        <AlertTriangle aria-hidden="true" className="size-5 shrink-0" />
        <p className="font-semibold">No pudimos cargar esta sección</p>
      </div>
      <p className="text-sm text-muted-foreground">{error.message}</p>
      <Button variant="outline" size="sm" onClick={reintentar}>
        <RefreshCw />
        Reintentar
      </Button>
    </div>
  )
}

export function Vacio({ titulo, detalle, accion, icono }: { titulo: string; detalle?: string; accion?: ReactNode; icono?: ReactNode }) {
  return (
    <div className="flex flex-col items-center justify-center gap-3 rounded-2xl border border-dashed bg-card/60 px-6 py-14 text-center">
      <div className="flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary">
        {icono ?? <Inbox aria-hidden="true" className="size-6" />}
      </div>
      <p className="font-semibold text-foreground">{titulo}</p>
      {detalle && <p className="max-w-md text-sm text-muted-foreground">{detalle}</p>}
      {accion && <div className="mt-1">{accion}</div>}
    </div>
  )
}
