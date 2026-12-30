import Link from "next/link"

export function Logo() {
  return (
    <Link href="/" aria-label="Rutix, inicio" className="inline-flex shrink-0 items-center gap-2.5 rounded-md py-1">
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
      <span className="text-2xl font-bold tracking-tight text-foreground">
        Rutix<span className="text-ring">.</span>
      </span>
    </Link>
  )
}
