import type { Metadata } from "next"

import { FormularioEntrar } from "@/features/acceso/components/formulario-entrar"

export const metadata: Metadata = { title: "Entrar" }

const avisos: Record<string, string> = {
  google: "No se pudo entrar con Google. Intenta de nuevo o usa tu contraseña.",
  cuenta: "La cuenta no está activa.",
}

// Solo se regresa al enlace de verificación; cualquier otro destino se ignora.
const enlaceVerificacion = /^\/api\/correo\/verificar\/\d+\/[a-f0-9]+\?[\w=&%-]+$/

export default async function Pagina({ searchParams }: { searchParams: Promise<{ error?: string; volver?: string }> }) {
  const { error, volver } = await searchParams
  const destino = typeof volver === "string" && enlaceVerificacion.test(volver) ? volver : undefined
  const aviso = destino ? "Inicia sesión para confirmar tu correo." : error ? avisos[error] : undefined
  return <FormularioEntrar aviso={aviso} volver={destino} />
}
