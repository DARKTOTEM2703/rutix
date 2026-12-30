"use client"

import { Search, SlidersHorizontal, X } from "lucide-react"

import { Button } from "@/components/ui/button"
import type { useFiltros } from "@/lib/use-filtros"

type Props = { filtros: ReturnType<typeof useFiltros>; etiqueta: string; estados: Record<string, string> }

/** Búsqueda por texto y estado. Al filtrar vuelve a la primera página. */
export function Filtros({ filtros, etiqueta, estados }: Props) {
  const activo = Boolean(filtros.valor("buscar") || filtros.valor("estado"))

  return (
    <search className="rounded-2xl border bg-card/95 p-4 shadow-xs">
      <form
        key={filtros.consulta}
        className="flex flex-wrap items-end gap-3.5"
        onSubmit={(e) => {
          e.preventDefault()
          const d = new FormData(e.currentTarget)
          filtros.cambiar({ buscar: String(d.get("buscar")).trim(), estado: String(d.get("estado")), page: "" })
        }}
      >
        <div className="grow basis-60">
          <label htmlFor="buscar" className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            {etiqueta}
          </label>
          <div className="relative mt-1.5">
            <Search aria-hidden="true" className="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-muted-foreground" />
            <input
              id="buscar"
              name="buscar"
              type="search"
              maxLength={50}
              placeholder="Escribe para buscar…"
              autoComplete="off"
              autoCapitalize="none"
              autoCorrect="off"
              spellCheck={false}
              defaultValue={filtros.valor("buscar")}
              className="control pl-10"
            />
          </div>
        </div>
        <div className="grow basis-44 sm:grow-0">
          <label htmlFor="estado" className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
            Estado
          </label>
          <select id="estado" name="estado" defaultValue={filtros.valor("estado")} className="control mt-1.5">
            <option value="">Todos los estados</option>
            {Object.entries(estados).map(([k, v]) => (
              <option key={k} value={k}>{v}</option>
            ))}
          </select>
        </div>
        <div className="flex items-center gap-2">
          <Button type="submit">
            <SlidersHorizontal />
            Filtrar
          </Button>
          {activo && (
            <Button
              type="button"
              variant="ghost"
              onClick={() => filtros.cambiar({ buscar: "", estado: "", page: "" })}
            >
              <X />
              Limpiar
            </Button>
          )}
        </div>
      </form>
    </search>
  )
}
