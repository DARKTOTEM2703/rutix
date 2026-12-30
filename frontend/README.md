# Frontend

Next.js y React. Consume la API de `../backend` bajo su mismo dominio (`next.config.ts` reenvía `/api` y `/webhooks`), así la sesión va en una cookie HttpOnly y no hay tokens en el navegador.

```bash
cp .env.example .env.local   # BACKEND_URL (se fija al compilar)
npm install
npm run dev                  # http://localhost:3000, con el backend en el puerto 8000
```

Mismo patrón y mismos módulos que el backend: `page` → `component` → `hook` o `service` → `lib/api`.

```
src/
├── app/                 Rutas: solo eligen qué pantalla mostrar
│   ├── (publico)/       Inicio, rastreo, acceso y registro
│   └── (privado)/       Panel, envíos, escáner, cuentas, finanzas y avisos
├── features/            Un módulo por tema
│   ├── acceso/  envios/  pagos/  usuarios/  expedientes/  finanzas/  notificaciones/  asistente/  empresa/
│   │   ├── components/  Pantallas y piezas del módulo
│   │   ├── hooks/       Datos que la pantalla mantiene al día (SWR)
│   │   ├── services/    Llamadas puntuales a la API
│   │   └── types.ts     Forma de los datos
├── components/
│   ├── ui/              Botón y tarjeta
│   ├── common/          Formularios, paginación, carga y errores
│   └── layout/          Encabezados y menú
└── lib/                 Cliente HTTP, formato de moneda y fecha
```

Ocultar un botón no es seguridad: cada permiso se valida en la API.
