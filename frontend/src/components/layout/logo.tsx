import Image from "next/image"
import Link from "next/link"

export function Logo() {
  return (
    <Link href="/" className="inline-block shrink-0 rounded-md bg-white p-1.5">
      <Image src="/logo.png" alt="Transportes Logísticos Rutix, inicio" width={160} height={52} priority style={{ height: 44, width: "auto" }} />
    </Link>
  )
}
