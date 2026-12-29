import Link from "next/link"

import { Button } from "@/components/ui/button"

import { Logo } from "./logo"

export function ZonaPublica({ children }: { children: React.ReactNode }) {
  return (
    <>
      <header className="border-b bg-card">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 py-3">
          <Logo />
          <nav aria-label="Principal" className="flex flex-wrap gap-2">
            <Button asChild variant="ghost"><Link href="/ayuda">Ayuda</Link></Button>
            <Button asChild variant="ghost"><Link href="/registro">Crear cuenta</Link></Button>
            <Button asChild><Link href="/entrar">Entrar</Link></Button>
          </nav>
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-10">{children}</main>
    </>
  )
}
