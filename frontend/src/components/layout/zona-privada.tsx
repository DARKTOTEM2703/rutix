"use client"

import {
  Building2,
  Bell,
  FileCheck2,
  HelpCircle,
  LayoutDashboard,
  LogOut,
  MailWarning,
  Menu,
  Navigation,
  Package,
  PlusCircle,
  QrCode,
  ShieldAlert,
  UserCircle,
  Users,
  Wallet,
  X,
} from "lucide-react"
import Link from "next/link"
import { usePathname, useRouter } from "next/navigation"
import { useEffect, useState } from "react"
import { useSWRConfig } from "swr"

import { Cargando, Fallo } from "@/components/common/estado-carga"
import { Badge } from "@/components/ui/badge"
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
  const { usuario, marca, cargando, error, recargar, puede } = useSesion()
  const sinLeer = useAvisosSinLeer(usuario !== null)
  const [reenvio, setReenvio] = useState("")
  const [menuAbierto, setMenuAbierto] = useState(false)

  useEffect(() => {
    if (cargando || error || usuario) return
    borrarRuta()
    router.replace("/entrar")
  }, [cargando, error, usuario, router])

  if (error && !usuario) return <main className="mx-auto max-w-6xl px-4 py-10"><Fallo error={error} reintentar={() => recargar()} /></main>
  if (!usuario) return <main className="mx-auto max-w-6xl px-4 py-10"><Cargando /></main>

  const enlaces = [
    { href: "/panel", texto: "Panel", icono: LayoutDashboard, ver: true },
    { href: "/envios", texto: "Envíos", icono: Package, ver: true },
    { href: "/envios/nuevo", texto: "Nuevo envío", icono: PlusCircle, ver: puede("envios.crear") },
    { href: "/escanear", texto: "Escanear QR", icono: QrCode, ver: puede("bodega.escanear") || puede("pwa.escanear") },
    { href: "/ruta", texto: "Mi ruta", icono: Navigation, ver: usuario.rol === "Repartidor" && usuario.estado === "activo" },
    { href: "/expediente", texto: "Mi expediente", icono: FileCheck2, ver: usuario.rol === "Repartidor" },
    { href: "/cuentas", texto: "Cuentas", icono: Users, ver: puede("clientes.ver") || puede("repartidores.ver") },
    { href: "/finanzas", texto: "Finanzas", icono: Wallet, ver: puede("finanzas.ver_movimientos") },
    { href: "/avisos", texto: "Avisos", icono: Bell, ver: true, contador: sinLeer },
    { href: "/empresa", texto: "Mi empresa", icono: Building2, ver: marca?.configurable && puede("sistema.empresa") },
    { href: "/perfil", texto: "Mi perfil", icono: UserCircle, ver: true },
    { href: "/ayuda", texto: "Ayuda e IA", icono: HelpCircle, ver: true },
  ].filter((item) => item.ver)

  const iniciales = usuario.nombre
    .split(" ")
    .filter(Boolean)
    .slice(0, 2)
    .map((p) => p[0]?.toUpperCase())
    .join("") || "U"

  const salir = async () => {
    try {
      await cerrarSesion()
    } catch (e) {
      return window.alert((e as Error).message)
    }
    borrarRuta()
    await mutate(() => true, undefined, { revalidate: false })
    router.push("/entrar")
  }

  return (
    <div className="min-h-dvh lg:grid lg:grid-cols-[256px_minmax(0,1fr)]">
      {/* Barra lateral en escritorio */}
      <aside className="no-imprimir hidden border-r bg-card/90 backdrop-blur-md lg:sticky lg:top-0 lg:flex lg:h-dvh lg:flex-col lg:justify-between lg:p-4">
        <div className="flex flex-col gap-5 overflow-y-auto">
          <div className="px-2 pt-1">
            <Logo />
          </div>
          <nav aria-label="Principal" className="flex flex-col gap-1">
            {enlaces.map(({ href, texto, icono: Icono, contador }) => {
              const activo = ruta === href || (href !== "/panel" && href !== "/envios" && ruta.startsWith(`${href}/`)) || (href === "/envios" && ruta.startsWith("/envios/") && ruta !== "/envios/nuevo")
              return (
                <Link
                  key={href}
                  href={href}
                  aria-current={ruta === href ? "page" : undefined}
                  className={cn(
                    "flex min-h-10 items-center justify-between gap-3 rounded-xl px-3 py-2 text-sm font-medium transition-colors",
                    activo
                      ? "bg-primary text-primary-foreground shadow-2xs"
                      : "text-muted-foreground hover:bg-muted hover:text-foreground"
                  )}
                >
                  <span className="flex items-center gap-2.5">
                    <Icono aria-hidden="true" className="size-4 shrink-0" />
                    <span>{texto}</span>
                  </span>
                  {Boolean(contador) && (
                    <span className={cn(
                      "rounded-full px-2 py-0.5 text-xs font-bold tabular-nums",
                      activo ? "bg-primary-foreground/20 text-primary-foreground" : "bg-primary/12 text-primary"
                    )}>
                      {contador}
                    </span>
                  )}
                </Link>
              )
            })}
          </nav>
        </div>

        <div className="mt-4 flex flex-col gap-3 border-t pt-4">
          <div className="flex items-center gap-3 px-2">
            <div aria-hidden="true" className="flex size-9 shrink-0 items-center justify-center rounded-xl bg-primary/12 text-xs font-bold text-primary">
              {iniciales}
            </div>
            <div className="min-w-0">
              <p className="truncate text-sm font-semibold text-foreground">{usuario.nombre}</p>
              <p className="truncate text-xs text-muted-foreground">{usuario.rol_etiqueta}</p>
            </div>
          </div>
          <Button variant="outline" size="sm" className="w-full justify-center" onClick={salir}>
            <LogOut />
            Cerrar sesión
          </Button>
        </div>
      </aside>

      {/* Cabecera móvil + contenido */}
      <div className="flex min-w-0 flex-col">
        <header className="no-imprimir sticky top-0 z-30 border-b bg-card/85 backdrop-blur-md lg:hidden">
          <div className="flex items-center justify-between gap-3 px-4 py-2.5">
            <Logo />
            <div className="flex items-center gap-2">
              <Button asChild variant="ghost" size="sm" aria-label={sinLeer ? `Avisos (${sinLeer} sin leer)` : "Avisos"}>
                <Link href="/avisos" className="relative">
                  <Bell />
                  {sinLeer > 0 && (
                    <span className="rounded-full bg-primary px-1.5 py-0.2 text-[11px] font-bold text-primary-foreground tabular-nums">
                      {sinLeer}
                    </span>
                  )}
                </Link>
              </Button>
              <Button
                variant="outline"
                size="sm"
                aria-expanded={menuAbierto}
                aria-controls="menu-movil"
                onClick={() => setMenuAbierto((v) => !v)}
              >
                {menuAbierto ? <X /> : <Menu />}
                Menú
              </Button>
            </div>
          </div>
          {menuAbierto && (
            <nav id="menu-movil" aria-label="Menú móvil" className="border-t bg-card px-4 py-3 shadow-md">
              <div className="grid grid-cols-2 gap-1.5 sm:grid-cols-3">
                {enlaces.map(({ href, texto, icono: Icono, contador }) => (
                  <Link
                    key={href}
                    href={href}
                    onClick={() => setMenuAbierto(false)}
                    aria-current={ruta === href ? "page" : undefined}
                    className={cn(
                      "flex min-h-11 items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium",
                      ruta === href ? "bg-primary text-primary-foreground" : "hover:bg-muted"
                    )}
                  >
                    <Icono aria-hidden="true" className="size-4 shrink-0" />
                    <span className="truncate">{texto}</span>
                    {Boolean(contador) && <Badge tono="marca" className="ml-auto">{contador}</Badge>}
                  </Link>
                ))}
              </div>
              <div className="mt-3 flex items-center justify-between border-t pt-3">
                <div className="min-w-0">
                  <p className="truncate text-sm font-semibold">{usuario.nombre}</p>
                  <p className="text-xs text-muted-foreground">{usuario.rol_etiqueta}</p>
                </div>
                <Button variant="outline" size="sm" onClick={salir}><LogOut />Salir</Button>
              </div>
            </nav>
          )}
        </header>

        <main className="mx-auto flex w-full max-w-6xl grow flex-col gap-6 px-4 py-7 sm:px-8 sm:py-9">
          {usuario.correo_verificado === false && (
            <div className="no-imprimir flex flex-wrap items-center gap-3 rounded-2xl border border-amber-500/30 bg-amber-500/8 p-4 text-sm">
              <MailWarning aria-hidden="true" className="size-5 shrink-0 text-amber-600 dark:text-amber-400" />
              <p className="grow">
                <strong className="font-semibold">Confirma tu correo para registrar envíos.</strong> Enviamos un enlace a <span className="font-medium">{usuario.email}</span>.
              </p>
              <Button variant="outline" size="sm" onClick={async () => {
                try {
                  await reenviarVerificacion()
                  setReenvio("Enlace enviado.")
                } catch (e) { setReenvio((e as Error).message) }
              }}>Reenviar enlace</Button>
              {reenvio && <span role="status" className="text-xs font-semibold">{reenvio}</span>}
            </div>
          )}
          {usuario.rol === "Repartidor" && usuario.estado === "pendiente" && (
            <div className="no-imprimir flex flex-wrap items-center gap-3 rounded-2xl border border-blue-500/30 bg-blue-500/8 p-4 text-sm">
              <ShieldAlert aria-hidden="true" className="size-5 shrink-0 text-blue-600 dark:text-blue-400" />
              <p className="grow">
                Podrás operar envíos cuando un administrador apruebe tu expediente.
              </p>
              <Button asChild variant="outline" size="sm">
                <Link href="/expediente">Completar mi expediente</Link>
              </Button>
            </div>
          )}
          {children}
        </main>
      </div>
    </div>
  )
}
