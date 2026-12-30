"use client"

import { Fallo } from "@/components/common/estado-carga"

export default function ErrorDePagina({ reset }: { error: Error; reset: () => void }) {
  return <main className="mx-auto max-w-6xl px-4"><Fallo error={new Error("Algo salió mal al mostrar esta página.")} reintentar={reset} /></main>
}
