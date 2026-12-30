"use client"

import { Bell, CheckCheck } from "lucide-react"
import Link from "next/link"

import { Cargando, Fallo, Vacio } from "@/components/common/estado-carga"
import { Badge } from "@/components/ui/badge"
import { Button } from "@/components/ui/button"
import { fechaHora } from "@/lib/formato"
import { cn } from "@/lib/utils"

import { useAvisos } from "../hooks/use-avisos"
import { marcarAvisosLeidos } from "../services/notificacion.service"

export function ListaAvisos() {
  const { data, error, mutate } = useAvisos()

  if (error && !data) return <Fallo error={error} reintentar={() => mutate()} />
  if (!data) return <Cargando />

  return (
    <div className="flex flex-col gap-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1>Avisos</h1>
          <p className="text-sm text-muted-foreground">Notificaciones sobre avances y cambios de estado en tus envíos</p>
        </div>
        {data.sin_leer > 0 && (
          <Button
            variant="outline"
            size="sm"
            onClick={async () => {
              try {
                await marcarAvisosLeidos()
                await mutate()
              } catch (e) {
                window.alert((e as Error).message)
              }
            }}
          >
            <CheckCheck />
            Marcar todo como leído ({data.sin_leer})
          </Button>
        )}
      </div>

      {data.avisos.length === 0 ? (
        <Vacio
          icono={<Bell aria-hidden="true" className="size-6" />}
          titulo="Aún no tienes avisos"
          detalle="Aquí verás las actualizaciones cada vez que uno de tus paquetes cambie de estado."
        />
      ) : (
        <ul className="divide-y overflow-hidden rounded-2xl border bg-card shadow-xs">
          {data.avisos.map((a) => (
            <li
              key={a.id}
              className={cn(
                "flex flex-wrap items-center justify-between gap-3 px-5 py-4 transition-colors hover:bg-muted/40",
                !a.leida && "bg-primary/4"
              )}
            >
              <div className="flex items-start gap-3">
                <span
                  aria-hidden="true"
                  className={cn("mt-2 size-2 shrink-0 rounded-full", a.leida ? "bg-border" : "bg-primary")}
                />
                <div>
                  <p className="text-sm">
                    <Link className="font-mono font-bold text-primary hover:underline" href={`/envios/${a.numero}`}>
                      {a.numero}
                    </Link>
                    {" — "}
                    <span className={cn(!a.leida && "font-semibold")}>{a.estado}</span>
                  </p>
                  <p className="mt-0.5 text-xs text-muted-foreground">{fechaHora(a.fecha)}</p>
                </div>
              </div>
              {!a.leida && <Badge tono="marca">Nuevo</Badge>}
            </li>
          ))}
        </ul>
      )}
    </div>
  )
}
