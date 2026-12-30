"use client"

import Link from "next/link"

import { useMarca } from "@/features/empresa/hooks/use-marca"

export function Logo() {
  const { nombre, logo } = useMarca()

  return (
    <Link href="/" aria-label={`${nombre}, inicio`} className="inline-flex min-w-0 shrink items-center gap-2.5 rounded-md py-1">
      {logo ? (
        // El logo de la empresa se sirve desde la API.
        // eslint-disable-next-line @next/next/no-img-element
        <img src={logo} alt="" className="h-9 w-auto max-w-24 shrink-0 rounded-md bg-white object-contain p-0.5" />
      ) : (
        <svg viewBox="0 0 64 64" width={38} height={38} aria-hidden="true" className="shrink-0">
          <rect width="64" height="64" rx="14" className="fill-primary" />
          <circle cx="18" cy="45.5" r="4" className="fill-[#74b9ff] dark:fill-[#06203f]/75" />
          <path
            d="M27 45.5H37.5A6.5 6.5 0 0 0 37.5 32.5H25.5A6.5 6.5 0 0 1 25.5 19.5H45.5M41 13.7L47 19.5L41 25.3"
            fill="none"
            stroke="currentColor"
            strokeWidth="5"
            strokeLinecap="round"
            strokeLinejoin="round"
            className="text-primary-foreground"
          />
        </svg>
      )}
      <span className="line-clamp-2 min-w-0 text-xl leading-tight font-bold tracking-tight break-words text-foreground">
        {nombre}<span className="text-ring">.</span>
      </span>
    </Link>
  )
}
