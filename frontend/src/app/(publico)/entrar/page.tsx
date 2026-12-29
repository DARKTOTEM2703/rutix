import type { Metadata } from "next"

import { FormularioEntrar } from "@/features/acceso/components/formulario-entrar"

export const metadata: Metadata = { title: "Entrar" }

const avisos: Record<string, string> = {
  google: "No se pudo entrar con Google. Intenta de nuevo o usa tu contraseña.",
  cuenta: "La cuenta no está activa.",
}

export default async function Pagina({ searchParams }: { searchParams: Promise<{ error?: string }> }) {
  const { error } = await searchParams
  return <FormularioEntrar aviso={error ? avisos[error] : undefined} />
}
