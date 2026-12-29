import { Button } from "@/components/ui/button"

export function Paginas({ actual, ultima, ir }: { actual: number; ultima: number; ir: (n: number) => void }) {
  if (ultima <= 1) return null
  return (
    <nav aria-label="Páginas" className="flex items-center gap-3">
      <Button variant="outline" disabled={actual <= 1} onClick={() => ir(actual - 1)}>Anterior</Button>
      <span>Página {actual} de {ultima}</span>
      <Button variant="outline" disabled={actual >= ultima} onClick={() => ir(actual + 1)}>Siguiente</Button>
    </nav>
  )
}
