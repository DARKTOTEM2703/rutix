import { Button } from "@/components/ui/button"

export function Cargando() {
  return <p role="status" className="py-8 text-muted-foreground">Cargando…</p>
}

export function Fallo({ error, reintentar }: { error: Error; reintentar: () => void }) {
  return (
    <div role="alert" className="flex flex-col items-start gap-3 py-8">
      <p>{error.message}</p>
      <Button variant="outline" onClick={reintentar}>Reintentar</Button>
    </div>
  )
}
