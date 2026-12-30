"use client"

import { useMarca } from "../hooks/use-marca"

/** El nombre de la empresa dentro de un texto, también en componentes de servidor. */
export function NombreMarca() {
  return <>{useMarca().nombre}</>
}
