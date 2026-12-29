import type { MetadataRoute } from "next"

export default function manifest(): MetadataRoute.Manifest {
  return {
    id: "/",
    name: "Rutix",
    short_name: "Rutix",
    description: "Registra, paga y rastrea tus envíos.",
    lang: "es-MX",
    start_url: "/panel",
    display: "standalone",
    background_color: "#f4f7fb",
    theme_color: "#00346e",
    icons: [
      { src: "/iconos/192.png", sizes: "192x192", type: "image/png" },
      { src: "/iconos/512.png", sizes: "512x512", type: "image/png" },
      { src: "/iconos/512.png", sizes: "512x512", type: "image/png", purpose: "maskable" },
    ],
  }
}
