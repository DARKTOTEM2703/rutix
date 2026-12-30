"use client"

import { ArrowRight, HelpCircle, ShieldCheck, Truck } from "lucide-react"
import Link from "next/link"
import { usePathname } from "next/navigation"

import { Button } from "@/components/ui/button"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { cn } from "@/lib/utils"

import { NombreMarca } from "@/features/empresa/components/nombre-marca"
import { Logo } from "./logo"

export function ZonaPublica({ children }: { children: React.ReactNode }) {
  const ruta = usePathname()
  const { usuario } = useSesion()

  return (
    <div className="flex min-h-dvh flex-col">
      <header className="sticky top-0 z-30 border-b bg-card/80 backdrop-blur-md">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
          <Logo />
          <nav aria-label="Principal" className="flex flex-wrap items-center gap-1.5 sm:gap-2">
            <Button asChild variant="ghost" size="sm" className={cn("hidden sm:inline-flex", ruta === "/ayuda" && "bg-muted")}>
              <Link href="/ayuda"><HelpCircle />Ayuda</Link>
            </Button>
            {usuario ? (
              <Button asChild size="sm">
                <Link href="/panel">Ir a mi panel<ArrowRight /></Link>
              </Button>
            ) : (
              <>
                <Button asChild variant="ghost" size="sm" className={cn(ruta === "/registro" && "bg-muted")}>
                  <Link href="/registro">Crear cuenta</Link>
                </Button>
                <Button asChild size="sm">
                  <Link href="/entrar">Entrar<ArrowRight /></Link>
                </Button>
              </>
            )}
          </nav>
        </div>
      </header>

      <main className="mx-auto w-full max-w-6xl grow px-4 py-10 sm:py-14">{children}</main>

      <footer className="border-t bg-card/60">
        <div className="mx-auto flex max-w-6xl flex-col justify-between gap-6 px-4 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center">
          <div className="flex flex-col gap-1.5">
            <div className="flex items-center gap-2 font-semibold text-foreground">
              <ShieldCheck aria-hidden="true" className="size-4 text-primary" />
              <span><NombreMarca /> · Logística y rastreo verificados</span>
            </div>
            <p className="text-xs">Cotización transparente, seguimiento en tiempo real y entrega confirmada con PIN.</p>
          </div>
          <nav aria-label="Pie de página" className="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium">
            <Link href="/" className="hover:text-foreground">Rastrear envío</Link>
            <Link href="/ayuda" className="hover:text-foreground">Centro de ayuda</Link>
            <Link href="/registro?tipo=repartidor" className="inline-flex items-center gap-1 hover:text-foreground">
              <Truck aria-hidden="true" className="size-3.5" />Ser repartidor
            </Link>
            <Link href="/entrar" className="hover:text-foreground">Acceso clientes</Link>
          </nav>
        </div>
      </footer>
    </div>
  )
}
