import type { Metadata } from "next"

import { Ayuda } from "@/features/asistente/components/ayuda"

export const metadata: Metadata = { title: "Ayuda" }

export default function Pagina() {
  return <Ayuda />
}
