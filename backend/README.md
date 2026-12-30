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

Cada petición baja por las capas en orden: `Requests` → `Controllers` → `Services` → `Models`.

```
app/
├── Controllers/     Reciben la petición, llaman al servicio y responden. Sin reglas de negocio
├── Services/        Reglas de negocio, consultas y transacciones
├── Models/          Tablas y relaciones (Eloquent)
├── Requests/        Validación y, cuando aplica, permiso
├── Resources/       Forma del JSON de respuesta
├── Middleware/      Cuenta activa y cabeceras de seguridad
├── Policies/        Quién puede hacer qué con cada envío
├── Enums/           Valores fijos: estados, roles y tipos
├── Integrations/    Stripe, LocationIQ y Gemini, con sus interfaces
├── Notifications/   Correos y avisos
├── Console/         Comando para importar los datos anteriores
└── Providers/       Arranque de Laravel: conecta interfaces con integraciones
```

### Qué hay fuera de `app`

| Carpeta | Qué es | ¿Se edita? |
|---|---|---|
| `routes/web.php` | Lista de direcciones de la API y qué controlador atiende cada una | Sí |
| `database/` | `migrations` crea las tablas, `seeders` pone datos iniciales y `factories` datos de prueba | Sí |
| `tests/` | Pruebas automáticas | Sí |
| `config/` | Ajustes: tarifas, correo, base de datos. Los secretos van en `.env` | A veces |
| `lang/` | Mensajes de validación en español | Casi nunca |
| `bootstrap/` | Encendido de Laravel y registro de middleware | Casi nunca |
| `public/` | Puerta de entrada: lo único que el servidor web debe publicar | No |
| `storage/` | Fotos subidas, registros y temporales | No |
| `resources/` | Plantillas; está vacía, pero Laravel espera que exista | No |
| `vendor/` | Librerías que descarga `composer install`. No se sube a GitHub | Nunca |

### Reglas para agregar código

1. **Idioma:** en inglés lo técnico que fija Laravel o React (carpetas, sufijos `Controller`, `Service`, `Request`, y los métodos `index`, `show`, `store`). En español lo del negocio (`EnvioService::crear`, `registrarReembolso`). No se mezclan dentro de un mismo nombre, salvo el sufijo.
1. **Sin repetir:** una regla vive en un solo servicio, y quien la necesite lo llama. Si dos pantallas comparten algo, va en `components/common` o `lib`.
1. Cada tipo de archivo va en su carpeta, sin subcarpetas por tema. El tema va en el nombre: `EnvioController`, `EnvioService`, `GuardarEnvioRequest`.
2. Un controlador no consulta la base ni decide reglas: llama a un servicio.
3. Un servicio no conoce la petición HTTP: recibe datos ya validados.
4. Todo servicio externo entra por `Integrations`, detrás de una interfaz.
5. `php artisan make:controller` y `make:request` crean los archivos en `app/Http`. Indica la ruta completa: `php artisan make:controller /App/Controllers/NuevoController`.

Las tarifas están en `config/envios.php` y los permisos por rol en `database/seeders/RolesPermisosSeeder.php`.

No hay capa de repositorios: Eloquent ya cumple esa función.

El costo, el estado, el pago y el rol nunca se toman de un formulario.

## Varias empresas (en desarrollo)

Con `EMPRESAS_DOMINIO`, `acme.dominio` entra a la empresa acme. `php artisan empresa:crear slug "Nombre"` crea el esquema y el usuario de una empresa; `empresa:migrar` actualiza todas. El plan está en [`docs/plan-multiempresa.md`](../docs/plan-multiempresa.md).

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
| LocationIQ | `LOCATIONIQ_API_KEY` | Sin clave no se puede cotizar ni registrar envíos |
| Asistente (Gemini) | `ASISTENTE_PROYECTO` | Credenciales por defecto de Google Cloud. Vacío: apagado |
| Correo | `MAIL_*` | Con `MAIL_MAILER=log` los correos quedan en `storage/logs` |

En producción, `TRUSTED_PROXIES` debe tener la IP del servidor de Next.js. Next.js no filtra `X-Forwarded-For`, así que el servidor de entrada debe **sobrescribirla** (nginx: `proxy_set_header X-Forwarded-For $remote_addr;`). Si no, los límites por IP se pueden evadir; el límite de acceso por cuenta sigue funcionando.

## Pendiente

Lo que falta migrar y el paso a Google Cloud están en [`docs/plan-migracion.md`](../docs/plan-migracion.md). Los reembolsos se hacen a mano en Stripe.
