import { ChevronLeft, ChevronRight } from "lucide-react"

import { Button } from "@/components/ui/button"

export function Paginas({ actual, ultima, ir }: { actual: number; ultima: number; ir: (n: number) => void }) {
  if (ultima <= 1) return null
  return (
    <nav aria-label="Páginas" className="flex items-center justify-between gap-3 rounded-2xl border bg-card px-4 py-2.5 shadow-2xs">
      <Button variant="outline" size="sm" disabled={actual <= 1} onClick={() => ir(actual - 1)}>
        <ChevronLeft />
        Anterior
      </Button>
      <span className="text-sm font-medium text-muted-foreground tabular-nums">
        Página <strong className="text-foreground">{actual}</strong> de {ultima}
      </span>
      <Button variant="outline" size="sm" disabled={actual >= ultima} onClick={() => ir(actual + 1)}>
        Siguiente
        <ChevronRight />
      </Button>
    </nav>
  )
}
