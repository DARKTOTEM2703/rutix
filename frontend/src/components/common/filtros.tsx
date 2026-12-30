"use client"

import { Button } from "@/components/ui/button"
import type { useFiltros } from "@/lib/use-filtros"

type Props = { filtros: ReturnType<typeof useFiltros>; etiqueta: string; estados: Record<string, string> }

/** Búsqueda por texto y estado. Al filtrar vuelve a la primera página. */
export function Filtros({ filtros, etiqueta, estados }: Props) {
  return (
    <search>
      <form key={filtros.consulta} className="flex flex-wrap items-end gap-4" onSubmit={(e) => {
        e.preventDefault()
        const d = new FormData(e.currentTarget)
        filtros.cambiar({ buscar: String(d.get("buscar")).trim(), estado: String(d.get("estado")), page: "" })
      }}>
        <div className="grow basis-56"><label htmlFor="buscar" className="font-medium">{etiqueta}</label>
          <input id="buscar" name="buscar" type="search" maxLength={50} autoComplete="off" autoCapitalize="none" autoCorrect="off" spellCheck={false} defaultValue={filtros.valor("buscar")} className="control mt-1.5" /></div>
        <div className="grow basis-48"><label htmlFor="estado" className="font-medium">Estado</label>
          <select id="estado" name="estado" defaultValue={filtros.valor("estado")} className="control mt-1.5">
            <option value="">Todos</option>{Object.entries(estados).map(([k, v]) => <option key={k} value={k}>{v}</option>)}
          </select></div>
        <Button type="submit" className="min-h-12">Filtrar</Button>
      </form>
    </search>
  )
}
