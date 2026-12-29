# Backend

API en Laravel 13, Eloquent y Postgres (Neon). La interfaz vive en `../frontend`.

## Arrancar

```bash
composer install
cp .env.example .env && php artisan key:generate   # llena DB_URL y DB_URL_DIRECTA
php artisan migrate --database=pgsql_directa       # conexión directa, sin pooler
php artisan db:seed                                # roles; en local crea también cuentas demo
php artisan serve
php artisan queue:work                             # envía los correos
```

Cuentas demo (solo `APP_ENV=local`): `administrador@demo.test`, `cliente@demo.test`, `repartidor@demo.test`, `bodeguista@demo.test`, etc. Contraseña: `password`.

## Dónde está cada cosa

| Carpeta | Contenido |
|---|---|
| `app/Acciones` | Operaciones del negocio: crear, cambiar estado, entregar, pagar |
| `app/Enums/EstadoEnvio.php` | Estados y transiciones permitidas |
| `app/Policies` | Quién puede hacer qué con cada envío |
| `app/Servicios` | Tarifa, distancia (LocationIQ) y Stripe |
| `config/envios.php` | Tarifas |
| `database/seeders/RolesPermisosSeeder.php` | Matriz de permisos por rol |

El costo, el estado, el pago y el rol nunca se toman de un formulario.

## Importar los datos anteriores

Con una base destino vacía y los roles sembrados (`php artisan db:seed --class=RolesPermisosSeeder`), configura `LEGADO_DB_*` y ejecuta:

```bash
php artisan legado:importar --simular
php artisan legado:importar
```

No importa imágenes, notificaciones ni movimientos contables. Omite e informa los envíos cuyo cliente ya no existe.

## Pruebas

```bash
php artisan test
vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/pint --test
```

## Integraciones

Cada una se activa al llenar sus variables en `.env`:

| Servicio | Variables | Configurar en el proveedor |
|---|---|---|
| Google | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET` | URI de retorno: `{FRONTEND_URL}/api/auth/google/callback` |
| Stripe | `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET` | Webhook: `{FRONTEND_URL}/webhooks/stripe`, evento `checkout.session.completed` |
| LocationIQ | `LOCATIONIQ_API_KEY` | Sin clave se cobra la tarifa sin distancia |
| Correo | `MAIL_*` | Con `MAIL_MAILER=log` los correos quedan en `storage/logs` |

En producción, `TRUSTED_PROXIES` debe tener la IP del servidor de Next.js. Next.js no filtra `X-Forwarded-For`, así que el servidor de entrada debe **sobrescribirla** (nginx: `proxy_set_header X-Forwarded-For $remote_addr;`). Si no, los límites por IP se pueden evadir; el límite de acceso por cuenta sigue funcionando.

## Fuera de alcance

CFDI (requiere un PAC), reembolsos, y documentos o fotos de repartidores.
