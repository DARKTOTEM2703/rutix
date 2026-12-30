# Rutix

Plataforma de paquetería: clientes, bodega, repartidores, pagos y rastreo.

![Panel de Rutix](docs/capturas/despues-panel.png)

## Qué hace

- **Envíos:** cotización por distancia calculada en el servidor, etiqueta con QR, bitácora de estados y entrega confirmada con PIN.
- **Roles y permisos:** cliente, repartidor, bodeguista, soporte, supervisor, contador y administrador.
- **Repartidores:** expediente con documentos en disco privado, revisión y ruta con navegación en Google Maps.
- **Pagos y finanzas:** Stripe Checkout con webhook firmado, cobro manual, reembolsos y resumen mensual.
- **Asistente:** Gemini con dos herramientas de solo lectura y topes diarios de uso.
- **Varias empresas (en desarrollo):** un esquema y un usuario de Postgres por empresa.

## Calidad

La [integración continua](.github/workflows/ci.yml) corre auditoría de dependencias, Pint, PHPStan y PHPUnit sobre Postgres en el backend; y auditoría, ESLint, compilación y tipos en el frontend. El frontend aún no tiene pruebas automáticas.

| Carpeta | Qué es |
|---|---|
| [`backend/`](backend/README.md) | API y reglas de negocio. Laravel 13, Eloquent y Postgres (Neon) |
| [`frontend/`](frontend/README.md) | Interfaz. Next.js y React |
| [`docs/`](docs/plan-migracion.md) | [Plan para terminar la migración](docs/plan-migracion.md), [guía para Google Cloud](docs/desplegar-google-cloud.md), [modelo de rentabilidad](docs/modelo-rentabilidad.xlsx) y [comparación del antes y el después](docs/antes-y-despues.md) |

La primera versión en PHP se retiró por sus fallas de seguridad. Sigue en el historial: `git show e5e3fde:legado/readme.md`.

## Probarlo en local

Requiere PHP 8.3 (`pdo_pgsql`), Composer, Node 24 y Docker (o un Postgres propio).

```bash
docker run -d --name rutix-pg -e POSTGRES_PASSWORD=local -e POSTGRES_DB=rutix -p 127.0.0.1:5432:5432 postgres:17-alpine
cd backend
composer install
cp .env.example .env && php artisan key:generate
```

En `backend/.env` pon `DB_URL` y `DB_URL_DIRECTA` con `postgresql://postgres:local@127.0.0.1:5432/rutix`. Después:

```bash
php artisan migrate --database=pgsql_directa
php artisan db:seed
cd .. && ./iniciar.sh     # http://localhost:3000
```

Cuentas demo (solo en local), contraseña `password`: `administrador@demo.test`, `cliente@demo.test`, `repartidor@demo.test`, `bodeguista@demo.test`.

Stripe, LocationIQ, Google, correo y el asistente son opcionales y se activan en `.env` ([detalle](backend/README.md#integraciones)). Sin clave de LocationIQ no se pueden cotizar ni registrar envíos nuevos; los de demostración sí se pueden operar. `./configurar-correo.sh` guarda y prueba la contraseña de aplicación de Gmail.
