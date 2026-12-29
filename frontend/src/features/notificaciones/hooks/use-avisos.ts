"use client"

import useSWR from "swr"

import { api } from "@/lib/api"

import type { Avisos } from "../types"

export const useAvisos = () => useSWR<Avisos>("/api/avisos", api)

/** Contador del menú: se actualiza cada minuto y solo con sesión iniciada. */
export const useAvisosSinLeer = (activo: boolean) =>
  useSWR<Avisos>(activo ? "/api/avisos" : null, api, { refreshInterval: 60_000 }).data?.sin_leer ?? 0
