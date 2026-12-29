import type { NextConfig } from "next"

const backend = process.env.BACKEND_URL ?? "http://127.0.0.1:8000"
const dev = process.env.NODE_ENV === "development"

// Next.js inserta scripts en línea al hidratar; por eso 'unsafe-inline' sin nonce.
const csp = [
  "default-src 'self'",
  `script-src 'self' 'unsafe-inline'${dev ? " 'unsafe-eval'" : ""}`,
  "style-src 'self' 'unsafe-inline'",
  "img-src 'self' data: blob:",
  "media-src 'self' blob:",
  "worker-src 'self' blob:",
  `connect-src 'self'${dev ? " ws:" : ""}`,
  "object-src 'none'",
  "base-uri 'self'",
  "form-action 'self'",
  "frame-ancestors 'none'",
].join("; ")

const nextConfig: NextConfig = {
  poweredByHeader: false,
  // Solo para la imagen de Docker: reúne lo necesario para correr sin node_modules.
  output: process.env.EMPAQUETAR ? "standalone" : undefined,
  // La API se publica bajo el mismo dominio: la cookie de sesión nunca cruza orígenes.
  async rewrites() {
    return [
      { source: "/api/:path*", destination: `${backend}/api/:path*` },
      { source: "/webhooks/:path*", destination: `${backend}/webhooks/:path*` },
    ]
  },
  async headers() {
    return [{
      source: "/((?!api/|webhooks/).*)",
      headers: [
        { key: "Content-Security-Policy", value: csp },
        { key: "X-Content-Type-Options", value: "nosniff" },
        { key: "Referrer-Policy", value: "strict-origin-when-cross-origin" },
        { key: "Permissions-Policy", value: "camera=(self), geolocation=(self), microphone=()" },
        { key: "Strict-Transport-Security", value: "max-age=31536000" },
      ],
    }]
  },
}

export default nextConfig
