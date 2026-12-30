"use client"

import { useSesion } from "@/features/acceso/hooks/use-sesion"

import type { Marca } from "../types"

/** Con qué nombre y logo se presenta esta instalación. Mientras carga, Rutix. */
export function useMarca(): Marca {
  return useSesion().marca ?? { nombre: "Rutix", logo: null, seguro: 5, urgente: 25, configurable: false }
}
