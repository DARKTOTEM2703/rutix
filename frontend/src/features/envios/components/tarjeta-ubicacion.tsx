"use client"

import { LocateFixed } from "lucide-react"
import { useState } from "react"

import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"

import { actualizarUbicacion } from "../services/operacion-envio.service"

export function TarjetaUbicacion({ numero, alActualizar }: { numero: string; alActualizar: () => Promise<unknown> }) {
  const [aviso, setAviso] = useState("")

  const actualizar = () => {
    setAviso("Obteniendo coordenadas GPS…")
    navigator.geolocation.getCurrentPosition(
      async (p) => {
        try {
          await actualizarUbicacion(numero, { lat: p.coords.latitude, lng: p.coords.longitude })
          setAviso("Ubicación reportada.")
          await alActualizar()
        } catch (f) {
          setAviso((f as Error).message)
        }
      },
      () => setAviso("No se pudo obtener la ubicación. Revisa el permiso del navegador."),
      { enableHighAccuracy: true, timeout: 15_000 }
    )
  }

  return (
    <Card className="p-5">
      <div className="flex items-center gap-2.5">
        <span className="flex size-8 items-center justify-center rounded-lg bg-primary/10 text-primary">
          <LocateFixed aria-hidden="true" className="size-4" />
        </span>
        <h2 className="text-base">Ubicación en ruta</h2>
      </div>
      <Button variant="outline" className="w-full" onClick={actualizar}>
        <LocateFixed />
        Actualizar mi ubicación GPS
      </Button>
      {aviso && <p role="status" className="text-xs font-medium text-muted-foreground">{aviso}</p>}
    </Card>
  )
}
