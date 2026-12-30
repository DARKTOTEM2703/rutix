"use client"

import { usePathname, useRouter, useSearchParams } from "next/navigation"

/** Filtros y página guardados en la dirección: se pueden compartir y sobreviven al botón Atrás. */
export function useFiltros() {
  const router = useRouter()
  const ruta = usePathname()
  const parametros = useSearchParams()

  const cambiar = (cambios: Record<string, string>) => {
    const n = new URLSearchParams(parametros)
    Object.entries(cambios).forEach(([k, v]) => (v ? n.set(k, v) : n.delete(k)))
    router.push(`${ruta}?${n}`)
  }

  return { consulta: parametros.toString(), valor: (clave: string) => parametros.get(clave) ?? "", cambiar }
}
