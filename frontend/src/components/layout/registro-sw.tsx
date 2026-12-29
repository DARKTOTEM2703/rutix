"use client"

import { useEffect } from "react"

/** Permite instalar la app y mostrar la última ruta sin conexión. En desarrollo estorbaría. */
export function RegistroSw() {
  useEffect(() => {
    if (process.env.NODE_ENV === "production" && "serviceWorker" in navigator) navigator.serviceWorker.register("/sw.js").catch(() => {})
  }, [])
  return null
}
