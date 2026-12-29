"use client"

import useSWR from "swr"

import { api, type Pagina } from "@/lib/api"

import type { Usuario } from "../types"

export const useUsuarios = (filtros: string) =>
  useSWR<Pagina<Usuario>>(`/api/usuarios?${filtros}`, api, { keepPreviousData: true })
