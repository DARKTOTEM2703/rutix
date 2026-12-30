# Rutix

Plataforma de paquetería: clientes, bodega, repartidores, pagos y rastreo.

| Carpeta | Qué es |
|---|---|
| [`backend/`](backend/README.md) | API y reglas de negocio. Laravel 13, Eloquent y Postgres (Neon) |
| [`frontend/`](frontend/README.md) | Interfaz. Next.js y React |
| [`docs/`](docs/plan-migracion.md) | [Plan para terminar la migración](docs/plan-migracion.md), [guía para Google Cloud](docs/desplegar-google-cloud.md), [modelo de rentabilidad](docs/modelo-rentabilidad.xlsx) y [comparación del antes y el después](docs/antes-y-despues.md) |

La primera versión en PHP se retiró por sus fallas de seguridad. Sigue en el historial: `git show e5e3fde:legado/readme.md`.

## Arrancar

```bash
./iniciar.sh              # todo junto, en http://localhost:3000
./configurar-correo.sh    # guarda y prueba la contraseña de aplicación de Gmail
```
