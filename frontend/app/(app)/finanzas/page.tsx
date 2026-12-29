"use client"

import { useState } from "react"
import useSWR from "swr"

import { Cargando, Fallo } from "@/components/estado-carga"
import { Campo, Formulario, Opciones } from "@/components/formulario"
import { Card } from "@/components/ui/card"
import { api, pesos } from "@/lib/api"
import { useSesion } from "@/lib/sesion"

type Datos = {
  mes: string
  resumen: { envios: number; otros_ingresos: number; gastos: number; balance: number }
  movimientos: { id: number; tipo: "ingreso" | "egreso"; concepto: string; categoria: string; monto_centavos: number; fecha: string }[]
}

export default function Finanzas() {
  const { puede } = useSesion()
  const [mes, setMes] = useState("")
  const { data, error, mutate } = useSWR<Datos>(`/api/finanzas${mes && `?mes=${mes}`}`, api, { keepPreviousData: true })

  if (error) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />
  const r = data.resumen

  return (
    <>
      <div className="flex flex-wrap items-end justify-between gap-4">
        <h1>Finanzas</h1>
        <div><label htmlFor="mes" className="font-medium">Mes</label><input id="mes" type="month" className="control mt-1.5" value={mes || data.mes} onChange={(e) => setMes(e.target.value)} /></div>
      </div>
      <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-lg border bg-border lg:grid-cols-4">
        {([["Cobrado por envíos", r.envios], ["Otros ingresos", r.otros_ingresos], ["Gastos", r.gastos], ["Balance", r.balance]] as const).map(([k, v]) => (
          <div key={k} className="flex flex-col-reverse justify-end bg-card p-5"><dt>{k}</dt><dd className="text-2xl font-semibold tabular-nums">{pesos(v)}</dd></div>
        ))}
      </dl>
      <div className="grid items-start gap-6 lg:grid-cols-[3fr_2fr]">
        {data.movimientos.length === 0 ? <p>No hay otros movimientos este mes.</p> : (
          <div className="tabla" tabIndex={0} role="region" aria-labelledby="t-mov"><table>
            <caption id="t-mov">Gastos y otros ingresos</caption>
            <thead><tr><th scope="col">Concepto</th><th scope="col">Categoría</th><th scope="col">Fecha</th><th scope="col">Monto</th></tr></thead>
            <tbody>{data.movimientos.map((m) => <tr key={m.id}>
              <th scope="row">{m.concepto}</th><td data-t="Categoría">{m.categoria}</td><td data-t="Fecha">{m.fecha}</td>
              <td data-t="Monto" className="tabular-nums">{m.tipo === "egreso" ? "−" : "+"}{pesos(m.monto_centavos)}</td>
            </tr>)}</tbody>
          </table></div>
        )}
        {puede("finanzas.registrar_pagos") && <Card><h2>Registrar movimiento</h2>
          <Formulario boton="Registrar" limpiar alEnviar={async (d) => { await api("/api/finanzas", { metodo: "POST", datos: d }); await mutate(); return "Movimiento registrado." }}>
            <Opciones nombre="tipo" etiqueta="Tipo" required><option value="egreso">Gasto</option><option value="ingreso">Ingreso</option></Opciones>
            <Campo nombre="concepto" etiqueta="Concepto" maxLength={255} required />
            <Campo nombre="categoria" etiqueta="Categoría" maxLength={100} required />
            <Campo nombre="monto" etiqueta="Monto (MXN)" type="number" min="0.01" step="0.01" required />
            <Campo nombre="fecha" etiqueta="Fecha" type="date" required />
          </Formulario></Card>}
      </div>
    </>
  )
}
