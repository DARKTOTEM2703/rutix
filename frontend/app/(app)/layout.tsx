"use client"

import Link from "next/link"
import { usePathname, useRouter } from "next/navigation"
import { useEffect, useState } from "react"
import useSWR, { useSWRConfig } from "swr"

import { Cargando, Fallo } from "@/components/estado-carga"
import { Logo } from "@/components/logo"
import { Button } from "@/components/ui/button"
import { api } from "@/lib/api"
import { useSesion } from "@/lib/sesion"
import { cn } from "@/lib/utils"

export default function Layout({ children }: { children: React.ReactNode }) {
  const router = useRouter()
  const ruta = usePathname()
  const { mutate } = useSWRConfig()
  const { usuario, cargando, error, recargar, puede } = useSesion()
  const { data: avisos } = useSWR<{ sin_leer: number }>(usuario ? "/api/avisos" : null, api, { refreshInterval: 60_000 })
  const [reenvio, setReenvio] = useState("")

  useEffect(() => {
    if (!cargando && !error && !usuario) router.replace("/entrar")
  }, [cargando, error, usuario, router])

  if (error) return <main className="mx-auto max-w-6xl px-4"><Fallo error={error} reintentar={() => recargar()} /></main>
  if (!usuario) return <main className="mx-auto max-w-6xl px-4"><Cargando /></main>

  const enlaces = [
    ["/panel", "Panel", true],
    ["/envios", "Envíos", true],
    ["/envios/nuevo", "Nuevo envío", puede("envios.crear")],
    ["/escanear", "Escanear", puede("bodega.escanear") || puede("pwa.escanear")],
    ["/cuentas", "Cuentas", puede("clientes.ver") || puede("repartidores.ver")],
    ["/finanzas", "Finanzas", puede("finanzas.ver_movimientos")],
    ["/avisos", avisos?.sin_leer ? `Avisos (${avisos.sin_leer})` : "Avisos", true],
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
            await api("/api/sesion", { metodo: "DELETE" })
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
                await api("/api/correo/reenviar", { metodo: "POST" })
                setReenvio("Enlace enviado.")
              } catch (e) { setReenvio((e as Error).message) }
            }}>Reenviar enlace</Button>
            <span role="status">{reenvio}</span>
          </div>
        )}
        {usuario.rol === "Repartidor" && usuario.estado === "pendiente" && <p className="rounded-lg border border-control p-4">Tu solicitud de repartidor está en revisión. Podrás operar envíos cuando la aprueben.</p>}
        {children}
      </main>
    </>
  )
}
