"use client"

import { AlertCircle, ArrowDownRight, ArrowUpRight, PlusCircle, TrendingUp, Wallet } from "lucide-react"
import Link from "next/link"
import { useState } from "react"

import { Cargando, Fallo, Vacio } from "@/components/common/estado-carga"
import { Campo, Formulario, Opciones } from "@/components/common/formulario"
import { Badge } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { pesos } from "@/lib/formato"
import { cn } from "@/lib/utils"

import { useFinanzas } from "../hooks/use-finanzas"
import { registrarMovimiento } from "../services/finanza.service"

export function ResumenFinanzas() {
  const { puede } = useSesion()
  const [mes, setMes] = useState("")
  const { data, error, mutate } = useFinanzas(mes)

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />
  // Si falla la consulta del mes elegido, `data` sigue siendo del anterior: no se muestran sus cifras.
  const otroMes = Boolean(error && mes && data.mes !== mes)
  const r = data.resumen

  const tarjetas = [
    { titulo: "Cobrado por envíos", valor: r.envios, icono: TrendingUp, tono: "text-primary bg-primary/10" },
    { titulo: "Otros ingresos", valor: r.otros_ingresos, icono: ArrowUpRight, tono: "text-emerald-600 bg-emerald-500/12 dark:text-emerald-400" },
    { titulo: "Gastos", valor: r.gastos, icono: ArrowDownRight, tono: "text-rose-600 bg-rose-500/12 dark:text-rose-400" },
    { titulo: "Balance neto", valor: r.balance, icono: Wallet, tono: r.balance >= 0 ? "text-emerald-600 bg-emerald-500/12 dark:text-emerald-400" : "text-rose-600 bg-rose-500/12 dark:text-rose-400" },
  ] as const

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-wrap items-end justify-between gap-4">
        <div>
          <h1>Finanzas</h1>
          <p className="text-sm text-muted-foreground">Control mensual de cobros por envíos, ingresos adicionales y egresos</p>
        </div>
        <div>
          <label htmlFor="mes" className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">Periodo</label>
          <input id="mes" type="month" className="control mt-1" value={mes || data.mes} onChange={(e) => setMes(e.target.value)} />
        </div>
      </div>

      {otroMes ? <Fallo error={error} reintentar={() => mutate()} /> : (
        <>
        <dl className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {tarjetas.map(({ titulo, valor, icono: Icono, tono }) => (
            <div key={titulo} className="flex flex-col justify-between gap-3 rounded-2xl border bg-card p-5 shadow-xs">
              <div className="flex items-center justify-between gap-2">
                <dt className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">{titulo}</dt>
                <span className={cn("flex size-8 items-center justify-center rounded-lg", tono)}>
                  <Icono aria-hidden="true" className="size-4" />
                </span>
              </div>
              <dd className="text-2xl font-extrabold tracking-tight tabular-nums">{pesos(valor)}</dd>
            </div>
          ))}
        </dl>

        {data.por_reembolsar.length > 0 && (
          <Card aria-labelledby="reembolsos" className="border-amber-500/30 bg-amber-500/6">
            <div className="flex items-center gap-2.5 text-amber-800 dark:text-amber-300">
              <AlertCircle aria-hidden="true" className="size-5 shrink-0" />
              <h2 id="reembolsos" className="text-base">Reembolsos pendientes ({data.por_reembolsar.length})</h2>
            </div>
            <ul className="flex flex-wrap gap-2">
              {data.por_reembolsar.map((e) => (
                <li key={e.numero}>
                  <Link
                    className="inline-flex items-center gap-2 rounded-xl border bg-card px-3 py-1.5 text-sm font-medium shadow-2xs hover:border-primary"
                    href={`/envios/${e.numero}`}
                  >
                    <span className="font-mono font-bold text-primary">{e.numero}</span>
                    <span className="tabular-nums">{pesos(e.costo_centavos)}</span>
                  </Link>
                </li>
              ))}
            </ul>
          </Card>
        )}

        <div className="grid items-start gap-6 lg:grid-cols-[1.45fr_1fr]">
          {data.movimientos.length === 0 ? (
            <Vacio
              icono={<Wallet aria-hidden="true" className="size-6" />}
              titulo="Sin movimientos manuales en este mes"
              detalle="Aquí aparecerán los gastos operativos, reembolsos y otros ingresos registrados."
            />
          ) : (
            <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-mov">
              <table>
                <caption id="t-mov">Gastos y otros ingresos del periodo</caption>
                <thead>
                  <tr>
                    <th scope="col">Concepto</th>
                    <th scope="col">Categoría</th>
                    <th scope="col">Fecha</th>
                    <th scope="col" className="text-right">Monto</th>
                  </tr>
                </thead>
                <tbody>
                  {data.movimientos.map((m) => (
                    <tr key={m.id}>
                      <th scope="row">{m.concepto}</th>
                      <td data-t="Categoría"><Badge tono="neutral">{m.categoria}</Badge></td>
                      <td data-t="Fecha" className="text-muted-foreground tabular-nums">{m.fecha}</td>
                      <td
                        data-t="Monto"
                        className={cn(
                          "font-bold tabular-nums sm:text-right",
                          m.tipo === "egreso" ? "text-rose-600 dark:text-rose-400" : "text-emerald-600 dark:text-emerald-400"
                        )}
                      >
                        {m.tipo === "egreso" ? "−" : "+"}{pesos(m.monto_centavos)}
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {puede("finanzas.registrar_pagos") && (
            <Card>
              <div className="flex items-center gap-2.5">
                <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
                  <PlusCircle aria-hidden="true" className="size-4" />
                </span>
                <h2 className="text-base">Registrar movimiento</h2>
              </div>
              <Formulario
                boton="Guardar movimiento"
                anchoCompleto
                limpiar
                alEnviar={async (d) => {
                  await registrarMovimiento(d)
                  await mutate()
                  return "Movimiento registrado."
                }}
              >
                <Opciones nombre="tipo" etiqueta="Tipo" required>
                  <option value="egreso">Gasto (egreso)</option>
                  <option value="ingreso">Otro ingreso</option>
                </Opciones>
                <Campo nombre="concepto" etiqueta="Concepto" placeholder="Ej. Combustible unidad 2" maxLength={255} required />
                <Campo nombre="categoria" etiqueta="Categoría" placeholder="Ej. Operación" maxLength={100} required />
                <div className="grid gap-4 sm:grid-cols-2">
                  <Campo nombre="monto" etiqueta="Monto (MXN)" type="number" min="0.01" step="0.01" placeholder="0.00" required />
                  <Campo nombre="fecha" etiqueta="Fecha" type="date" required />
                </div>
              </Formulario>
            </Card>
          )}
        </div>
        </>
      )}
    </div>
  )
}
