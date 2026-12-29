import { Card } from "@/components/ui/card"

import type { Expediente } from "../types"

const nombres = { foto: "Foto del rostro", identificacion: "Identificación oficial", licencia: "Licencia de conducir" }

export function DatosExpediente({ expediente: e }: { expediente: Expediente }) {
  const declara = [
    [e.certificacion_medica, "certificado médico"], [e.carta_no_antecedentes, "carta de no antecedentes"],
    [e.certificacion_carga, "cargas especiales"], [e.conocimiento_rutas, "rutas nacionales"],
  ].filter(([tiene]) => tiene).map(([, texto]) => texto).join(", ")
  const datos: [string, React.ReactNode][] = [
    ["Vehículo", `${e.vehiculo}, ${e.placa}`],
    ["Capacidad", `${e.capacidad_toneladas} toneladas`],
    ["Edad", `${e.edad} años`],
    ["Licencia", `${e.tipo_licencia}, ${e.num_licencia}`],
    ["Vence", <>{e.licencia_vence}{e.licencia_vencida && <strong className="text-destructive"> (vencida)</strong>}</>],
    ["Experiencia", `${e.anos_experiencia} años`],
    ["Declara tener", declara || "Nada marcado"],
  ]

  return (
    <div className="grid items-start gap-6 lg:grid-cols-2">
      <Card>
        <dl className="grid grid-cols-[auto_1fr] gap-x-6 gap-y-3">
          {datos.map(([k, v]) => <div key={k} className="contents"><dt className="text-muted-foreground">{k}</dt><dd className="min-w-0 break-words">{v}</dd></div>)}
        </dl>
      </Card>
      <ul className="grid gap-4 sm:grid-cols-3 lg:grid-cols-1">{e.documentos.map((d) => (
        <li key={d.tipo}><figure className="rounded-lg border bg-card p-3">
          <figcaption className="mb-2 font-medium">{nombres[d.tipo]}</figcaption>
          <a href={d.url} target="_blank" rel="noreferrer">
            {/* Requiere la sesión, así que no pasa por el optimizador de imágenes. */}
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src={d.url} alt={`${nombres[d.tipo]}, abrir en grande`} className="max-h-72 w-full rounded-md object-contain" />
          </a>
        </figure></li>
      ))}</ul>
    </div>
  )
}
