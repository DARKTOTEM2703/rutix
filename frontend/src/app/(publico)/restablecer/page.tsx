import type { Metadata } from "next"

import { FormularioRestablecer } from "@/features/acceso/components/formulario-restablecer"

// El enlace trae un token: que no salga en la cabecera Referer.
export const metadata: Metadata = { title: "Nueva contraseña", referrer: "no-referrer" }

export default async function Pagina({ searchParams }: { searchParams: Promise<{ token?: string; email?: string }> }) {
  const { token = "", email = "" } = await searchParams
  return <FormularioRestablecer token={token} email={email} />
}
