"use client"

import useSWR from "swr"

import { api, type Pagina } from "@/lib/api"

import { rutaEnvio } from "../services/envio.service"
import type { DetalleEnvio, Envio, TotalEstado } from "../types"

export const useEnvios = (filtros: string) =>
  useSWR<Pagina<Envio>>(`/api/envios?${filtros}`, api, { keepPreviousData: true })

/** Con `esperarPago` consulta cada 3 s hasta que la pasarela confirme el cobro. */
export const useEnvio = (numero: string, esperarPago: boolean) =>
  useSWR<DetalleEnvio>(rutaEnvio(numero), api, {
    refreshInterval: (d) => (esperarPago && d?.data.estado_pago === "pendiente" ? 3_000 : 0),
  })

export const useTotalesPorEstado = () =>
  useSWR<{ estados: TotalEstado[] }>("/api/panel", api, { refreshInterval: 120_000 })

export const useRuta = () => useSWR<{ data: Envio[] }>("/api/ruta", api, { refreshInterval: 120_000 })
