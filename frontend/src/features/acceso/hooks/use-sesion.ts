"use client"

import useSWR from "swr"

import { api } from "@/lib/api"
import type { Usuario } from "@/features/usuarios/types"

/** Los permisos solo deciden qué se muestra; quien autoriza es siempre la API. */
export function useSesion() {
  const { data, error, mutate } = useSWR<{ usuario: Usuario | null; google: boolean }>("/api/sesion", api)
  const usuario = data?.usuario ?? null

  return { usuario, google: data?.google ?? false, cargando: !data && !error, error, recargar: mutate, puede: (permiso: string) => usuario?.permisos?.includes(permiso) ?? false }
}
