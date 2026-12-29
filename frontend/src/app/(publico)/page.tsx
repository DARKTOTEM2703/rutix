import Link from "next/link"

import { Button } from "@/components/ui/button"
import { RastreoPublico } from "@/features/envios/components/rastreo-publico"

const pasos = [
  ["Registra el envío", "Captura origen, destino y paquete. Ves el costo antes de confirmar."],
  ["Paga y sigue el avance", "Paga en línea y recibe un aviso cada vez que tu paquete cambia de estado."],
  ["Entrega con PIN", "Quien recibe da un PIN al repartidor. Sin él, la entrega no se confirma."],
]

export default function Inicio() {
  return (
    <div className="flex flex-col gap-16">
      <div className="grid items-start gap-10 lg:grid-cols-2">
        <div className="flex flex-col items-start gap-5">
          <h1 className="text-4xl sm:text-5xl">Llevamos tu carga, impulsamos tu éxito</h1>
          <p className="max-w-prose text-lg text-muted-foreground">Registra tus envíos, conoce el costo y sigue cada paquete hasta su destino.</p>
          <Button asChild><Link href="/registro">Registrar un envío</Link></Button>
        </div>
        <RastreoPublico />
      </div>
      <section aria-labelledby="como">
        <h2 id="como" className="mb-6 text-2xl">Cómo funciona</h2>
        <ol className="grid gap-8 md:grid-cols-3">
          {pasos.map(([titulo, texto]) => (
            <li key={titulo} className="border-t-2 border-primary pt-4"><h3 className="font-semibold">{titulo}</h3><p className="mt-1 text-muted-foreground">{texto}</p></li>
          ))}
        </ol>
      </section>
      <p className="border-t pt-6">¿Tienes vehículo? <Link className="text-primary underline" href="/registro?tipo=repartidor">Solicita ser repartidor</Link>.</p>
    </div>
  )
}
