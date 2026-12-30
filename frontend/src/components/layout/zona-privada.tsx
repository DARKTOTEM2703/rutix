"use client"

import Link from "next/link"
import { usePathname, useRouter } from "next/navigation"
import { useEffect, useState } from "react"
import { useSWRConfig } from "swr"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Button } from "@/components/ui/button"
import { useSesion } from "@/features/acceso/hooks/use-sesion"
import { reenviarVerificacion } from "@/features/acceso/services/cuenta.service"
import { cerrarSesion } from "@/features/acceso/services/sesion.service"
import { useAvisosSinLeer } from "@/features/notificaciones/hooks/use-avisos"
import { borrarRuta } from "@/lib/ruta-local"
import { cn } from "@/lib/utils"

import { Logo } from "./logo"

export function ZonaPrivada({ children }: { children: React.ReactNode }) {
  const router = useRouter()
  const ruta = usePathname()
  const { mutate } = useSWRConfig()
  const { usuario, cargando, error, recargar, puede } = useSesion()
  const sinLeer = useAvisosSinLeer(usuario !== null)
  const [reenvio, setReenvio] = useState("")

  useEffect(() => {
    if (cargando || error || usuario) return
    // La sesión terminó, aunque no se haya pulsado «Salir».
    borrarRuta()
    router.replace("/entrar")
  }, [cargando, error, usuario, router])

  if (error && !usuario) return <main className="mx-auto max-w-6xl px-4"><Fallo error={error} reintentar={() => recargar()} /></main>
  if (!usuario) return <main className="mx-auto max-w-6xl px-4"><Cargando /></main>

  const enlaces = [
    ["/panel", "Panel", true],
    ["/envios", "Envíos", true],
    ["/envios/nuevo", "Nuevo envío", puede("envios.crear")],
    ["/escanear", "Escanear", puede("bodega.escanear") || puede("pwa.escanear")],
    ["/ruta", "Mi ruta", usuario.rol === "Repartidor" && usuario.estado === "activo"],
    ["/expediente", "Mi expediente", usuario.rol === "Repartidor"],
    ["/cuentas", "Cuentas", puede("clientes.ver") || puede("repartidores.ver")],
    ["/finanzas", "Finanzas", puede("finanzas.ver_movimientos")],
    ["/avisos", sinLeer ? `Avisos (${sinLeer})` : "Avisos", true],
    ["/perfil", "Mi perfil", true],
    ["/ayuda", "Ayuda", true],
  ] as const

  return (
    <>
      <header className="no-imprimir border-b bg-card">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-4 py-3">
          <Logo />
          <nav aria-label="Principal" className="order-last flex w-full flex-wrap gap-1 lg:order-none lg:w-auto lg:grow">
            {enlaces.filter(([, , ver]) => ver).map(([href, texto]) => (
              <Link key={href} href={href} aria-current={ruta === href ? "page" : undefined}
                className={cn("inline-flex min-h-11 items-center rounded-md px-3 hover:bg-muted", ruta === href && "bg-muted font-semibold")}>{texto}</Link>
            ))}
          </nav>
          <Button variant="outline" className="ml-auto" onClick={async () => {
            try { await cerrarSesion() } catch (e) { return window.alert((e as Error).message) }
            borrarRuta()
            // Borra de memoria los datos de quien sale.
            await mutate(() => true, undefined, { revalidate: false })
            router.push("/entrar")
          }}>Salir</Button>
        </div>
      </header>
      <main className="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-8">
        {usuario.correo_verificado === false && (
          <div className="no-imprimir flex flex-wrap items-center gap-3 rounded-lg border border-control p-4">
            <p className="grow">Confirma tu correo para registrar envíos. Enviamos un enlace a {usuario.email}.</p>
            <Button variant="outline" onClick={async () => {
              try {
                await reenviarVerificacion()
                setReenvio("Enlace enviado.")
              } catch (e) { setReenvio((e as Error).message) }
            }}>Reenviar enlace</Button>
            <span role="status">{reenvio}</span>
          </div>
        )}
        {usuario.rol === "Repartidor" && usuario.estado === "pendiente" && <p className="rounded-lg border border-control p-4">Podrás operar envíos cuando aprobemos tu expediente. <Link className="text-primary underline" href="/expediente">Ver o completar mi expediente</Link></p>}
        {children}
      </main>
    </>
  )
}
