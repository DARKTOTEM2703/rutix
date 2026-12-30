import { ExternalLink } from "lucide-react"

import { Badge } from "@/components/ui/badge"
import { Card } from "@/components/ui/card"

import type { Expediente } from "../types"

const nombres = { foto: "Foto del rostro", identificacion: "Identificación oficial", licencia: "Licencia de conducir" }

export function DatosExpediente({ expediente: e }: { expediente: Expediente }) {
  const declara = [
    [e.certificacion_medica, "certificado médico"],
    [e.carta_no_antecedentes, "carta de no antecedentes"],
    [e.certificacion_carga, "cargas especiales"],
    [e.conocimiento_rutas, "rutas nacionales"],
  ].filter(([tiene]) => tiene).map(([, texto]) => texto).join(", ")

  const datos: { etiqueta: string; valor: React.ReactNode }[] = [
    { etiqueta: "Vehículo", valor: `${e.vehiculo} · ${e.placa}` },
    { etiqueta: "Capacidad", valor: `${e.capacidad_toneladas} toneladas` },
    { etiqueta: "Edad", valor: `${e.edad} años` },
    { etiqueta: "Licencia", valor: `${e.tipo_licencia} · ${e.num_licencia}` },
    {
      etiqueta: "Vigencia",
      valor: (
        <span className="inline-flex items-center gap-2">
          <span>{e.licencia_vence}</span>
          {e.licencia_vencida && <Badge tono="peligro">Vencida</Badge>}
        </span>
      ),
    },
    { etiqueta: "Experiencia", valor: `${e.anos_experiencia} años` },
    { etiqueta: "Declara tener", valor: declara || "Nada marcado" },
  ]

  return (
    <div className="grid items-start gap-6 lg:grid-cols-2">
      <Card>
        <h2 className="text-base">Ficha del operador</h2>
        <dl className="grid grid-cols-1 gap-y-3 border-t pt-4 text-sm sm:grid-cols-[130px_1fr] sm:gap-x-6">
          {datos.map(({ etiqueta, valor }) => (
            <div key={etiqueta} className="contents">
              <dt className="font-medium text-muted-foreground">{etiqueta}</dt>
              <dd className="min-w-0 break-words font-medium">{valor}</dd>
            </div>
          ))}
        </dl>
      </Card>

      <ul className="grid gap-4 sm:grid-cols-3 lg:grid-cols-1">
        {e.documentos.map((d) => (
          <li key={d.tipo}>
            <figure className="overflow-hidden rounded-2xl border bg-card p-4 shadow-xs">
              <figcaption className="mb-2.5 flex items-center justify-between text-sm font-semibold">
                <span>{nombres[d.tipo]}</span>
                <ExternalLink aria-hidden="true" className="size-3.5 text-muted-foreground" />
              </figcaption>
              <a href={d.url} target="_blank" rel="noreferrer" className="block overflow-hidden rounded-xl border bg-muted/30">
                {/* eslint-disable-next-line @next/next/no-img-element */}
                <img src={d.url} alt={`${nombres[d.tipo]}, abrir en grande`} className="max-h-72 w-full object-contain" />
              </a>
            </figure>
          </li>
        ))}
      </ul>
    </div>
  )
}
