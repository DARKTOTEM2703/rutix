import * as React from "react"

import { cn } from "@/lib/utils"

export function Card({ className, ...props }: React.ComponentProps<"section">) {
  return (
    <section
      className={cn("flex flex-col gap-4 rounded-2xl border bg-card/95 p-6 shadow-xs backdrop-blur-xs", className)}
      {...props}
    />
  )
}
