"use client"

import { Camera, CameraOff, QrCode, Search } from "lucide-react"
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
      lector.current ??= new Lector(
        video.current,
        ({ data }) => {
          const numero = data.trim()
          if (!formato.test(numero)) return setAviso("Ese código QR no pertenece a un envío válido.")
          lector.current?.stop()
          router.push(`/envios/${numero}`)
        },
        { preferredCamera: "environment", highlightScanRegion: true }
      )
      await lector.current.start()
      setActivo(true)
    } catch {
      setAviso("No se pudo abrir la cámara. Revisa el permiso o busca por número.")
    }
  }

  return (
    <div className="flex flex-col gap-6">
      <div>
        <h1>Escanear paquete</h1>
        <p className="text-sm text-muted-foreground">Apunta al código QR de la etiqueta o ingresa el número manualmente</p>
      </div>

      <div className="grid items-start gap-6 lg:grid-cols-2">
        <Card className="items-center text-center">
          {!activo && (
            <div className="flex aspect-video w-full flex-col items-center justify-center gap-3 rounded-2xl border-2 border-dashed bg-muted/40 p-6 text-muted-foreground">
              <QrCode aria-hidden="true" className="size-10 text-primary" />
              <p className="text-sm font-medium">Lector de etiquetas QR</p>
            </div>
          )}
          <video
            ref={video}
            muted
            playsInline
            aria-label="Vista de la cámara"
            className={activo ? "aspect-square w-full rounded-2xl border object-cover" : "hidden"}
          />
          {activo ? (
            <Button variant="outline" className="w-full" onClick={() => { lector.current?.stop(); setActivo(false) }}>
              <CameraOff />
              Detener cámara
            </Button>
          ) : (
            <Button className="w-full" onClick={iniciar}>
              <Camera />
              Activar cámara
            </Button>
          )}
          {aviso && <p role="status" className="text-sm font-medium text-destructive">{aviso}</p>}
        </Card>

        <Card>
          <div className="flex items-center gap-2.5">
            <span className="flex size-9 items-center justify-center rounded-xl bg-primary/10 text-primary">
              <Search aria-hidden="true" className="size-4" />
            </span>
            <div>
              <h2 className="text-base">Búsqueda manual</h2>
              <p className="text-xs text-muted-foreground">Abre la ficha escribiendo el folio</p>
            </div>
          </div>
          <Formulario
            boton="Abrir envío"
            anchoCompleto
            alEnviar={async (d) => {
              router.push(`/envios/${encodeURIComponent(String(d.get("numero")).trim().toUpperCase())}`)
            }}
          >
            <Campo
              nombre="numero"
              etiqueta="Número de rastreo"
              placeholder="Ej. RUTIX-A1B2C3D4"
              pattern="[A-Za-z0-9\-]{3,20}"
              maxLength={20}
              autoComplete="off"
              autoCapitalize="characters"
              spellCheck={false}
              className="font-mono uppercase"
              required
            />
          </Formulario>
        </Card>
      </div>
    </div>
  )
}
