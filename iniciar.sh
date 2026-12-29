#!/usr/bin/env bash
# Arranca Rutix completo: API, correos en cola e interfaz. Ctrl+C detiene todo.
set -euo pipefail
cd "$(dirname "$0")"

for puerto in 8000 3000; do
  if (exec 3<>"/dev/tcp/127.0.0.1/$puerto") 2>/dev/null; then
    echo "El puerto $puerto está ocupado. Cierra ese programa y vuelve a intentar." >&2
    exit 1
  fi
done

[ -f backend/.env ] || { echo "Falta backend/.env (copia backend/.env.example)." >&2; exit 1; }
[ -d backend/vendor ] || (cd backend && composer install)
[ -d frontend/node_modules ] || (cd frontend && npm ci)

set -m # cada proceso en su propio grupo, para detener también a sus hijos
pids=()
detener() { trap - EXIT INT TERM; for p in "${pids[@]}"; do kill -- "-$p" 2>/dev/null || true; done; }
trap detener EXIT INT TERM

(cd backend && exec php artisan serve --host=127.0.0.1 --port=8000) & pids+=($!)
(cd backend && exec php artisan queue:listen --tries=3) & pids+=($!)
(cd frontend && exec npm run dev -- --hostname 127.0.0.1 --port 3000) & pids+=($!)

echo "Rutix: http://localhost:3000  (Ctrl+C para detener)"
wait -n
