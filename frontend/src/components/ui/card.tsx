import * as React from "react"

import { cn } from "@/lib/utils"

export function Card({ className, ...props }: React.ComponentProps<"section">) {
  return <section className={cn("flex flex-col gap-4 rounded-lg border bg-card p-5", className)} {...props} />
}
