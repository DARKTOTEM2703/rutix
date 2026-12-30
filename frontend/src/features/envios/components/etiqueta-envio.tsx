"use client"

import { Printer } from "lucide-react"
import QRCode from "qrcode"
import useSWR from "swr"

import { Button } from "@/components/ui/button"

import type { Envio } from "../types"

/** El QR se genera aquí mismo: el número no se envía a servicios externos. */
export function EtiquetaEnvio({ envio }: { envio: Envio }) {
  const { data } = useSWR(["qr", envio.numero], ([, n]) => QRCode.toDataURL(n, { width: 240, margin: 2 }))

  return (
    <div className="flex items-center gap-3 rounded-2xl border bg-card p-3 shadow-2xs">
      {/* eslint-disable-next-line @next/next/no-img-element */}
      {data && <img src={data} alt={`Código QR de ${envio.numero}`} width={76} height={76} className="rounded-lg border" />}
      <div className="no-imprimir flex flex-col gap-1.5">
        <span className="text-xs font-medium text-muted-foreground">Etiqueta QR</span>
        <Button variant="outline" size="sm" onClick={() => window.print()}>
          <Printer />
          Imprimir
        </Button>
      </div>
      <p className="hidden text-sm print:block">
        <strong>{envio.contacto.nombre}</strong>
        <br />
        {envio.destino}
      </p>
    </div>
  )
}
