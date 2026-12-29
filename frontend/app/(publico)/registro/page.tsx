import type { Metadata } from "next"

import { Registro } from "./registro"

export const metadata: Metadata = { title: "Crear cuenta" }

export default async function Pagina({ searchParams }: { searchParams: Promise<{ tipo?: string }> }) {
  return <Registro inicial={(await searchParams).tipo === "repartidor" ? "repartidor" : "cliente"} />
}
