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

Son tres capas. Cada petición baja por ellas en orden: `Http` → `Services` → `Models`.

| Capa | Carpeta | Qué va ahí |
|---|---|---|
| 1. Entrada | `app/Http/Requests` | Validación y, cuando aplica, permiso |
| | `app/Http/Controllers` | Recibe la petición, llama al servicio y responde. Sin reglas de negocio |
| | `app/Http/Resources` | Forma del JSON de respuesta |
| | `app/Http/Middleware` | Filtros comunes: cuenta activa y cabeceras de seguridad |
| 2. Negocio | `app/Services` | Reglas, consultas, transacciones y las interfaces que necesitan |
| 3. Datos | `app/Models` | Tablas y relaciones (Eloquent) |
| | `app/Enums` | Valores fijos: estados, roles y tipos |

El resto de `app/` apoya a esas capas:

| Carpeta | Para qué |
|---|---|
| `app/Integrations` | Código que habla con Stripe y LocationIQ |
| `app/Notifications` | Correos y avisos |
| `app/Policies` | Quién puede hacer qué con cada envío |
| `app/Providers` | Arranque de Laravel: conecta interfaces con integraciones |
| `app/Console` | Comando para importar los datos anteriores |

Fuera de `app/`: las tarifas están en `config/envios.php` y los permisos por rol en `database/seeders/RolesPermisosSeeder.php`.

`Controllers`, `Requests` y `Services` se dividen en los mismos módulos, que también usa el frontend: `Acceso`, `Envios`, `Pagos`, `Usuarios`, `Finanzas` y `Notificaciones`.

```
app/Http/Requests/Envios/GuardarEnvioRequest.php
app/Http/Controllers/Envios/EnvioController.php
app/Services/Envios/EnvioService.php
```

No hay capa de repositorios: Eloquent ya cumple esa función.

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
