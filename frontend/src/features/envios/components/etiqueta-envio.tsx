"use client"

import QRCode from "qrcode"
import useSWR from "swr"

import { Button } from "@/components/ui/button"

import type { Envio } from "../types"

/** El QR se genera aquí mismo: el número no se envía a servicios externos. */
export function EtiquetaEnvio({ envio }: { envio: Envio }) {
  const { data } = useSWR(["qr", envio.numero], ([, n]) => QRCode.toDataURL(n, { width: 240, margin: 2 }))

  return (
    <div className="flex items-end gap-3">
      <Button variant="outline" className="no-imprimir" onClick={() => window.print()}>Imprimir etiqueta</Button>
      {/* eslint-disable-next-line @next/next/no-img-element */}
      {data && <img src={data} alt={`Código QR de ${envio.numero}`} width={120} height={120} className="rounded-md" />}
      <p className="hidden print:block">{envio.contacto.nombre}<br />{envio.destino}</p>
    </div>
  )
}
