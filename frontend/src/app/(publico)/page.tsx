import {
  ArrowRight,
  BellRing,
  CreditCard,
  KeyRound,
  PackagePlus,
  ShieldCheck,
  Sparkles,
  Truck,
  WifiOff,
} from "lucide-react"
import Link from "next/link"

import { NombreMarca } from "@/features/empresa/components/nombre-marca"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"
import { RastreoPublico } from "@/features/envios/components/rastreo-publico"

const pasos = [
  {
    numero: "01",
    icono: PackagePlus,
    titulo: "Cotiza y registra en minutos",
    texto: "Captura origen, destino, peso y tipo de paquete. Conoces la distancia exacta y el costo antes de confirmar.",
  },
  {
    numero: "02",
    icono: CreditCard,
    titulo: "Paga y sigue cada movimiento",
    texto: "Paga en línea con tarjeta o en recepción. Recibes avisos automáticos desde bodega hasta que sale a tu puerta.",
  },
  {
    numero: "03",
    icono: KeyRound,
    titulo: "Entrega blindada con PIN",
    texto: "Quien recibe obtiene un código único de 6 dígitos por correo. Sin ese PIN, nadie puede cerrar la entrega.",
  },
]

const ventajas = [
  { icono: ShieldCheck, titulo: "Repartidores verificados", texto: "Revisión de identificación, licencia vigente y capacidad de carga." },
  { icono: BellRing, titulo: "Trazabilidad completa", texto: "Bitácora con fecha, hora y estado desde recolección hasta entrega." },
  { icono: WifiOff, titulo: "Ruta disponible sin red", texto: "App instalable para repartidores con respaldo local de su última ruta." },
  { icono: Sparkles, titulo: "Asistente inteligente", texto: "Resuelve dudas y consulta tus envíos al instante en el centro de ayuda." },
]

export default function Inicio() {
  return (
    <div className="flex flex-col gap-20">
      {/* Hero + Rastreador */}
      <section className="grid items-center gap-10 lg:grid-cols-[1.15fr_0.85fr] lg:gap-12">
        <div className="flex flex-col items-start gap-6">
          <Badge tono="marca" punto className="px-3 py-1 text-xs">
            Logística moderna · Entrega verificada con PIN
          </Badge>

          <h1 className="text-4xl leading-[1.1] font-extrabold tracking-tight text-balance sm:text-5xl lg:text-[3.35rem]">
            Tus envíos bajo control,{" "}
            <span className="bg-linear-to-r from-primary to-accent bg-clip-text text-transparent">
              de origen a destino.
            </span>
          </h1>

          <p className="max-w-xl text-base leading-relaxed text-muted-foreground sm:text-lg">
            Cotiza por distancia real, paga en línea de forma segura y sigue cada paquete en tiempo real hasta su confirmación con PIN en manos de quien recibe.
          </p>

          <div className="flex flex-wrap items-center gap-3">
            <Button asChild size="lg">
              <Link href="/registro">
                Registrar un envío
                <ArrowRight />
              </Link>
            </Button>
            <Button asChild variant="outline" size="lg">
              <Link href="/ayuda">Cómo funciona</Link>
            </Button>
          </div>

          <dl className="mt-2 grid w-full grid-cols-3 gap-4 border-t pt-6 text-sm">
            <div>
              <dt className="text-xs text-muted-foreground">Cotización</dt>
              <dd className="mt-0.5 font-bold text-foreground">100% transparente</dd>
            </div>
            <div>
              <dt className="text-xs text-muted-foreground">Seguridad</dt>
              <dd className="mt-0.5 font-bold text-foreground">PIN de 6 dígitos</dd>
            </div>
            <div>
              <dt className="text-xs text-muted-foreground">Seguimiento</dt>
              <dd className="mt-0.5 font-bold text-foreground">Tiempo real</dd>
            </div>
          </dl>
        </div>

        <RastreoPublico />
      </section>

      {/* Cómo funciona */}
      <section aria-labelledby="como" className="flex flex-col gap-8">
        <div className="flex flex-col gap-2">
          <span className="text-xs font-bold tracking-wider text-primary uppercase">Proceso simple</span>
          <h2 id="como" className="text-2xl font-bold sm:text-3xl">Cómo funciona <NombreMarca /></h2>
        </div>

        <ol className="grid gap-6 md:grid-cols-3">
          {pasos.map(({ numero, icono: Icono, titulo, texto }) => (
            <li key={numero}>
              <Card className="h-full justify-between transition-all hover:-translate-y-0.5 hover:shadow-md">
                <div className="flex flex-col gap-4">
                  <div className="flex items-center justify-between">
                    <span className="flex size-11 items-center justify-center rounded-xl bg-primary/10 text-primary">
                      <Icono aria-hidden="true" className="size-5" />
                    </span>
                    <span className="font-mono text-xs font-bold text-muted-foreground">{numero}</span>
                  </div>
                  <h3 className="text-base font-bold text-foreground">{titulo}</h3>
                  <p className="text-sm leading-relaxed text-muted-foreground">{texto}</p>
                </div>
              </Card>
            </li>
          ))}
        </ol>
      </section>

      {/* Capacidades */}
      <section aria-label="Ventajas de la plataforma" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {ventajas.map(({ icono: Icono, titulo, texto }) => (
          <div key={titulo} className="flex flex-col gap-2.5 rounded-2xl border bg-card/70 p-5">
            <Icono aria-hidden="true" className="size-5 text-primary" />
            <h3 className="text-sm font-bold">{titulo}</h3>
            <p className="text-xs leading-relaxed text-muted-foreground">{texto}</p>
          </div>
        ))}
      </section>

      {/* Banner repartidores */}
      <section className="relative overflow-hidden rounded-3xl bg-[#06224a] px-6 py-10 text-white shadow-md sm:px-10 sm:py-12">
        <div className="relative z-10 flex flex-col items-start justify-between gap-6 md:flex-row md:items-center">
          <div className="flex max-w-xl flex-col gap-2.5">
            <div className="inline-flex items-center gap-2 text-xs font-semibold tracking-wider text-sky-300 uppercase">
              <Truck aria-hidden="true" className="size-4" />
              Red de operadores
            </div>
            <h2 className="text-2xl font-bold text-white sm:text-3xl">¿Tienes moto, auto, camioneta o camión?</h2>
            <p className="text-sm leading-relaxed text-sky-100/85 sm:text-base">
              Sube tu expediente digital, recibe rutas organizadas con navegación directa en Google Maps y confirma entregas desde tu celular.
            </p>
          </div>
          <Button asChild size="lg" className="bg-white text-[#06224a] hover:bg-sky-50">
            <Link href="/registro?tipo=repartidor">
              Solicitar ser repartidor
              <ArrowRight />
            </Link>
          </Button>
        </div>
      </section>
    </div>
  )
}
