"use client"

import useSWR from "swr"

import { api, type Pagina } from "@/lib/api"

import type { Usuario } from "../types"

export const useUsuarios = (pagina: number) =>
  useSWR<Pagina<Usuario>>(`/api/usuarios?page=${pagina}`, api, { keepPreviousData: true })
