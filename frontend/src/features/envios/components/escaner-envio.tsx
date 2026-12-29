"use client"

import { useRouter } from "next/navigation"
import { useEffect, useRef, useState } from "react"
import type QrScanner from "qr-scanner"

import { Campo, Formulario } from "@/components/common/formulario"
import { Button } from "@/components/ui/button"
import { Card } from "@/components/ui/card"

const formato = /^[A-Za-z0-9-]{3,20}$/

export function EscanerEnvio() {
  const router = useRouter()
  const video = useRef<HTMLVideoElement>(null)
  const lector = useRef<QrScanner | null>(null)
  const [activo, setActivo] = useState(false)
  const [aviso, setAviso] = useState("")

  useEffect(() => () => lector.current?.destroy(), [])

  const iniciar = async () => {
    setAviso("")
    try {
      const { default: Lector } = await import("qr-scanner")
      if (!video.current) return
      lector.current ??= new Lector(video.current, ({ data }) => {
        const numero = data.trim()
        if (!formato.test(numero)) return setAviso("Ese código no es de un envío.")
        lector.current?.stop()
        router.push(`/envios/${numero}`)
      }, { preferredCamera: "environment", highlightScanRegion: true })
      await lector.current.start()
      setActivo(true)
    } catch {
      setAviso("No se pudo abrir la cámara. Revisa el permiso o escribe el número.")
    }
  }

  return (
    <>
      <h1>Escanear paquete</h1>
      <div className="grid items-start gap-6 lg:grid-cols-2">
        <Card>
          <video ref={video} muted playsInline aria-label="Vista de la cámara" className={activo ? "aspect-square w-full rounded-md object-cover" : "hidden"} />
          {activo
            ? <Button variant="outline" onClick={() => { lector.current?.stop(); setActivo(false) }}>Detener cámara</Button>
            : <Button onClick={iniciar}>Abrir cámara</Button>}
          <p role="status">{aviso}</p>
        </Card>
        <Card>
          <Formulario boton="Buscar" alEnviar={async (d) => { router.push(`/envios/${encodeURIComponent(String(d.get("numero")).trim().toUpperCase())}`) }}>
            <Campo nombre="numero" etiqueta="O escribe el número" pattern="[A-Za-z0-9\-]{3,20}" maxLength={20} autoComplete="off" autoCapitalize="characters" spellCheck={false} required />
          </Formulario>
        </Card>
      </div>
    </>
  )
}
