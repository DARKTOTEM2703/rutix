import type { Metadata, Viewport } from "next"
import { Geist } from "next/font/google"
import { Suspense } from "react"

import { RegistroSw } from "@/components/layout/registro-sw"

import "./globals.css"

const geist = Geist({ variable: "--font-geist", subsets: ["latin"] })

export const metadata: Metadata = {
  title: { default: "Rutix", template: "%s · Rutix" },
  description: "Registra, paga y rastrea tus envíos.",
}

export const viewport: Viewport = { colorScheme: "light dark", themeColor: "#00346e" }

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="es-MX">
      <body className={`${geist.variable} font-sans antialiased`}><Suspense>{children}</Suspense><RegistroSw /></body>
    </html>
  )
}
