"use client"

import useSWR, { useSWRConfig } from "swr"

import { api } from "@/lib/api"
import type { Marca } from "@/features/empresa/types"
import type { Usuario } from "@/features/usuarios/types"

/** Los permisos solo deciden qué se muestra; quien autoriza es siempre la API. */
export function useSesion() {
  const { data, error, mutate } = useSWR<{ usuario: Usuario | null; google: boolean; asistente: boolean; marca: Marca }>("/api/sesion", api)
  const usuario = data?.usuario ?? null

  return { usuario, google: data?.google ?? false, asistente: data?.asistente ?? false, marca: data?.marca, cargando: !data && !error, error, recargar: mutate, puede: (permiso: string) => usuario?.permisos?.includes(permiso) ?? false }
}

/** Al entrar con otra cuenta en la misma pestaña, nada de la anterior debe quedar en caché. */
export function useOlvidarDatos() {
  const { mutate } = useSWRConfig()
  return () => mutate((clave) => clave !== "/api/sesion", undefined, { revalidate: false })
}
