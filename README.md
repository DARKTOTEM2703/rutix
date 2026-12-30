# Rutix

[English](README.en.md)

Plataforma de paquetería: clientes, bodega, repartidores, pagos y rastreo.

![Panel de Rutix (datos de demostración)](docs/capturas/despues-panel.png)

## Problema

Un servicio de envíos necesita que cliente, bodega, repartidor y administración trabajen sobre el mismo estado del paquete, sin que el navegador pueda decidir precios, pagos, estados o permisos.

## Funcionalidades

- **Envíos:** cotización por distancia calculada en el servidor, etiqueta con QR, bitácora de estados y entrega con PIN.
- **Roles:** cliente, repartidor, bodeguista, soporte, supervisor, contador y administrador.
- **Repartidores:** expediente con documentos en disco privado, revisión y ruta con enlaces de navegación a Google Maps.
- **Pagos y finanzas:** Stripe Checkout con webhook firmado, cobro manual, registro de reembolsos y resumen mensual.
- **Asistente:** modelo Gemini con dos herramientas de solo lectura y topes diarios.
- **Varias empresas (experimental):** un esquema y un usuario de Postgres por empresa.

## Arquitectura

```mermaid
flowchart LR
  N[Navegador] -->|cookie HttpOnly + CSRF| W[Next.js]
  W -->|reenvía /api y /webhooks| A[API Laravel]
  A --> P[(PostgreSQL)]
  A -.opcional.-> S[Stripe]
  A -.opcional.-> L[LocationIQ]
  A -.opcional.-> G[Gemini]
  A -.opcional.-> C[Correo SMTP]
```

Capas del backend: `Requests` → `Controllers` → `Services` → `Models`. Los servicios externos entran por `Integrations`, detrás de interfaces.

## Stack

Laravel 13 (PHP 8.3), Eloquent, PostgreSQL 17, Next.js 16, React 19, TypeScript, Tailwind 4.

## Estructura

| Ruta | Contenido |
|---|---|
| [`backend/`](backend/README.md) | API y reglas de negocio |
| [`frontend/`](frontend/README.md) | Interfaz web |
| `docs/` | Capturas y plantilla de servicio para Cloud Run (con marcadores, sin valores) |
| `.github/workflows/ci.yml` | Integración continua |

## Instalación

Requiere PHP 8.3 (`pdo_pgsql`), Composer, Node 24 y Docker (o un PostgreSQL propio).

```bash
docker run -d --name rutix-pg -e POSTGRES_PASSWORD="$DB_PASSWORD" -e POSTGRES_DB=rutix -p 127.0.0.1:5432:5432 postgres:17-alpine
cd backend && composer install
cp .env.example .env && php artisan key:generate
cd ../frontend && npm ci && cp .env.example .env.local
```

## Configuración

En `backend/.env` define `DB_URL` y `DB_URL_DIRECTA` (`postgresql://postgres:<contraseña>@127.0.0.1:5432/rutix`). Stripe, LocationIQ, Google, correo y el asistente son opcionales ([detalle](backend/README.md#integraciones)). Sin clave de LocationIQ no se pueden cotizar ni registrar envíos nuevos; los de demostración sí se pueden operar.

## Ejecución

```bash
cd backend && php artisan migrate --database=pgsql_directa && php artisan db:seed && cd ..
./iniciar.sh     # http://localhost:3000
```

Cuentas demo (solo con `APP_ENV=local`), contraseña `password`: `administrador@demo.test`, `cliente@demo.test`, `repartidor@demo.test`, `bodeguista@demo.test`.

## Pruebas

```bash
cd backend && php artisan test && vendor/bin/phpstan analyse --memory-limit=1G && vendor/bin/pint --test
cd frontend && npm run lint && npm run build && npm run tipos
```

Las pruebas de aislamiento entre empresas necesitan PostgreSQL (variables `DB_*`, ver el workflow de CI).

Resultado en esta copia (30-dic-2026, local):

| Comprobación | Resultado |
|---|---|
| PHPUnit sobre PostgreSQL 17 | 60/60 (570 aserciones) |
| Pint, PHPStan, `composer audit` | Sin errores ni avisos |
| Frontend: lint, compilación, tipos | Correctos |
| `npm audit --omit=dev` | 0 vulnerabilidades |

El frontend no tiene pruebas automáticas. Stripe, LocationIQ, Google, Gemini y correo no se ejercitan contra los servicios reales.

## Seguridad

- Sesión en cookie HttpOnly con protección CSRF; no hay tokens en el almacenamiento del navegador.
- Permisos validados en la API (roles y políticas); ocultar un botón no es el control.
- Costo, estado, pago y rol nunca se toman del formulario.
- Webhook de Stripe con firma verificada y proceso idempotente.
- Límites de peticiones por ruta y por cuenta. En producción hay que configurar `TRUSTED_PROXIES`.
- Los documentos de repartidores se guardan fuera de la carpeta pública.

## Demo

Sin demo pública enlazada. Capturas con datos ficticios en [`docs/capturas/`](docs/capturas).

## Decisiones técnicas

| Decisión | Motivo | Costo |
|---|---|---|
| Next.js como intermediario de la API | Mismo dominio: cookie de sesión sin tokens en el navegador | Un salto más; hay que sobrescribir `X-Forwarded-For` en el proxy de entrada |
| Sin capa de repositorios | Eloquent ya cumple esa función | Servicios acoplados al ORM |
| Esquema y usuario de Postgres por empresa | La base niega el acceso cruzado aunque el código falle | Hay que guardar cifrada una contraseña por empresa y migrar cada esquema |
| Integraciones detrás de interfaces | Probar sin servicios reales | Más archivos |

La primera versión, en PHP, se reescribió por completo por fallas de seguridad; su código ya no está en la versión actual, solo en el historial (carpeta `legado/`). El comando `legado:importar` migra datos desde aquel esquema.

## Limitaciones

- La cotización usa un servidor OSRM de demostración, no apto para producción.
- La creación del cobro en Stripe ocurre dentro de una transacción de base de datos.
- Sin pruebas de punta a punta automatizadas.
- Multiempresa: faltan cobros por empresa y subdominios publicados; dentro de una empresa están apagados el acceso con Google y el pago en línea.
- Sin facturación CFDI.
- El envío real de correo no está comprobado.

## Estado real

| Componente | Estado |
|---|---|
| Envíos, roles, expedientes, ruta, finanzas | Implementado; probado en backend con pruebas automáticas |
| Frontend | Implementado; compila y pasa lint y tipos, sin pruebas automáticas |
| Stripe, asistente, LocationIQ, Google, correo | Implementado; No verificado en esta copia contra servicios reales |
| Multiempresa | Experimental |
| Despliegue de esta copia | Pendiente |
| Facturas CFDI | Pendiente |

Parte del desarrollo se hizo con asistencia de herramientas de IA.
