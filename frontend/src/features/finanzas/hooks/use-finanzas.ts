"use client"

import useSWR from "swr"

import { api } from "@/lib/api"

import type { ResumenMensual } from "../types"

/** `mes` en formato AAAA-MM; vacío para el mes en curso. */
export const useFinanzas = (mes: string) =>
  useSWR<ResumenMensual>(`/api/finanzas${mes && `?mes=${mes}`}`, api, { keepPreviousData: true })
