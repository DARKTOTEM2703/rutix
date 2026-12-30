"use client"

import { ArrowUpRight, CheckCircle2, Navigation, Package, PlusCircle, QrCode } from "lucide-react"
import Link from "next/link"
import { useSearchParams } from "next/navigation"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Badge, tonoEstadoEnvio } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { useSesion } from "@/features/acceso/hooks/use-sesion"

import { useTotalesPorEstado } from "../hooks/use-envios"

export function PanelEnvios() {
  const { usuario, puede } = useSesion()
  const { data, error, mutate } = useTotalesPorEstado()
  const verificado = useSearchParams().get("correo") === "verificado"

  const totalGlobal = data?.estados.reduce((acc, e) => acc + e.total, 0) ?? 0

  return (
    <div className="flex flex-col gap-6">
      {verificado && (
        <div role="status" className="flex items-center gap-3 rounded-2xl border border-success/30 bg-success/8 px-4 py-3.5 text-sm font-medium text-success">
          <CheckCircle2 aria-hidden="true" className="size-5 shrink-0" />
          <span>¡Correo confirmado con éxito! Ya puedes cotizar y registrar tus envíos.</span>
        </div>
      )}

      <div className="flex flex-wrap items-start justify-between gap-4 rounded-2xl border bg-card/95 p-6 shadow-xs">
        <div className="flex flex-col gap-1.5">
          <div className="flex flex-wrap items-center gap-2.5">
            <h1>Hola, {usuario?.nombre}</h1>
            {usuario?.rol_etiqueta && <Badge tono="marca">{usuario.rol_etiqueta}</Badge>}
          </div>
          <p className="text-sm text-muted-foreground">
            Resumen operativo en tiempo real · <strong className="text-foreground tabular-nums">{totalGlobal}</strong> envíos registrados
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2.5">
          {puede("envios.crear") && (
            <Button asChild size="sm">
              <Link href="/envios/nuevo"><PlusCircle />Nuevo envío</Link>
            </Button>
          )}
          {(puede("bodega.escanear") || puede("pwa.escanear")) && (
            <Button asChild variant="outline" size="sm">
              <Link href="/escanear"><QrCode />Escanear QR</Link>
            </Button>
          )}
          {usuario?.rol === "Repartidor" && usuario.estado === "activo" && (
            <Button asChild variant="outline" size="sm">
              <Link href="/ruta"><Navigation />Mi ruta</Link>
            </Button>
          )}
          <Button asChild variant="outline" size="sm">
            <Link href="/envios"><Package />Ver envíos</Link>
          </Button>
        </div>
      </div>

      {error && !data ? (
        <Fallo error={error} reintentar={() => mutate()} />
      ) : !data ? (
        <Cargando />
      ) : (
        <ul className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
          {data.estados.map((e) => (
            <li key={e.clave}>
              <Link
                href={`/envios?estado=${e.clave}`}
                className="group flex h-full flex-col justify-between gap-4 rounded-2xl border bg-card p-5 shadow-2xs transition-all hover:-translate-y-0.5 hover:border-primary/40 hover:shadow-sm"
              >
                <div className="flex items-center justify-between gap-2">
                  <Badge tono={tonoEstadoEnvio(e.clave)} punto>{e.etiqueta}</Badge>
                  <ArrowUpRight aria-hidden="true" className="size-4 text-muted-foreground transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5 group-hover:text-primary" />
                </div>
                <div>
                  <span className="text-3xl font-extrabold tracking-tight text-foreground tabular-nums">{e.total}</span>
                  <p className="mt-0.5 text-xs text-muted-foreground">Filtrar por este estado</p>
                </div>
              </Link>
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
