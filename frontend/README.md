# Frontend

Next.js y React. Consume la API de `../backend` bajo su mismo dominio (`next.config.ts` reenvía `/api` y `/webhooks`), así la sesión va en una cookie HttpOnly y no hay tokens en el navegador.

```bash
cp .env.example .env.local   # BACKEND_URL (se fija al compilar)
npm install
npm run dev                  # http://localhost:3000, con el backend en el puerto 8000
```

| Carpeta | Contenido |
|---|---|
| `app/(publico)` | Inicio, rastreo, acceso y registro |
| `app/(app)` | Panel, envíos, escáner, cuentas, finanzas y avisos |
| `components/formulario.tsx` | Formularios con errores por campo |
| `lib/api.ts` | Cliente de la API |

Ocultar un botón no es seguridad: cada permiso se valida en la API.
