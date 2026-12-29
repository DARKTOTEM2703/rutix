"use client"

import useSWR from "swr"

import { api } from "@/lib/api"

import type { RespuestaExpediente } from "../types"

export const useMiExpediente = () => useSWR<RespuestaExpediente>("/api/expediente", api, { revalidateOnFocus: false })

export const useExpediente = (usuarioId: string) =>
  useSWR<RespuestaExpediente>(`/api/usuarios/${encodeURIComponent(usuarioId)}/expediente`, api)
