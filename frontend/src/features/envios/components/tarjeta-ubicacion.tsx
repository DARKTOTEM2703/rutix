"use client"

import { useState } from "react"

import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"

import { actualizarUbicacion } from "../services/operacion-envio.service"

export function TarjetaUbicacion({ numero, alActualizar }: { numero: string; alActualizar: () => Promise<unknown> }) {
  const [aviso, setAviso] = useState("")

  const actualizar = () => {
    setAviso("Obteniendo ubicación…")
    navigator.geolocation.getCurrentPosition(async (p) => {
      try {
        await actualizarUbicacion(numero, { lat: p.coords.latitude, lng: p.coords.longitude })
        setAviso("Ubicación actualizada.")
        await alActualizar()
      } catch (f) { setAviso((f as Error).message) }
    }, () => setAviso("No se pudo obtener la ubicación. Revisa el permiso del navegador."), { enableHighAccuracy: true, timeout: 15_000 })
  }

  return (
    <Card>
      <h2>Ubicación</h2>
      <Button variant="outline" onClick={actualizar}>Actualizar mi ubicación</Button>
      <p role="status">{aviso}</p>
    </Card>
  )
}
