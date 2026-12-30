import { ArrowLeft, Compass } from "lucide-react"
import Link from "next/link"

import { Button } from "@/components/ui/button"

export default function NoEncontrada() {
  return (
    <main className="mx-auto flex max-w-xl flex-col items-center gap-4 px-4 py-24 text-center">
      <div className="flex size-14 items-center justify-center rounded-2xl bg-primary/10 text-primary">
        <Compass aria-hidden="true" className="size-7" />
      </div>
      <h1>No encontramos esta página</h1>
      <p className="text-muted-foreground">Verifica la dirección o vuelve a la pantalla principal de Rutix.</p>
      <Button asChild variant="outline">
        <Link href="/"><ArrowLeft />Volver al inicio</Link>
      </Button>
    </main>
  )
}
