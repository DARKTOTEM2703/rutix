import type { Metadata } from "next"

import { FormularioRegistro } from "@/features/acceso/components/formulario-registro"

export const metadata: Metadata = { title: "Crear cuenta" }

export default async function Pagina({ searchParams }: { searchParams: Promise<{ tipo?: string }> }) {
  return <FormularioRegistro inicial={(await searchParams).tipo === "repartidor" ? "repartidor" : "cliente"} />
}
