import Link from "next/link"

export default function NoEncontrada() {
  return (
    <main className="mx-auto flex max-w-6xl flex-col items-start gap-4 px-4 py-16">
      <h1>No encontramos esta página</h1>
      <Link className="text-primary underline" href="/">Ir al inicio</Link>
    </main>
  )
}
