#!/usr/bin/env bash
# Guarda la contraseña de aplicación de Gmail en backend/.env y prueba el acceso.
set -euo pipefail
cd "$(dirname "$0")/backend"

read -rsp "Pega las 16 letras de Google y presiona Enter (no se verán): " clave; echo
clave="${clave//[[:space:]]/}"
[[ "$clave" =~ ^[A-Za-z]{16}$ ]] || { echo "No son 16 letras. No se cambió nada." >&2; exit 1; }

CLAVE="$clave" php -r '
$e = file_get_contents(".env");
foreach (["MAIL_PASSWORD" => getenv("CLAVE"), "MAIL_MAILER" => "smtp"] as $k => $v) {
    $e = preg_match("/^$k=/m", $e) ? preg_replace("/^$k=.*$/m", "$k=$v", $e) : rtrim($e)."\n$k=$v\n";
}
file_put_contents(".env", $e);'
php artisan config:clear --quiet

if php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try { $t = $app["mail.manager"]->mailer("smtp")->getSymfonyTransport(); $t->start(); $t->stop(); } catch (Throwable) { exit(1); }'; then
  echo "Listo: Gmail aceptó la contraseña. Los correos ya salen de verdad."
else
  sed -i.tmp 's/^MAIL_MAILER=.*/MAIL_MAILER=log/' .env && rm -f .env.tmp
  echo "Gmail la rechazó. Revisa que sea de la cuenta de MAIL_USERNAME en backend/.env." >&2
  exit 1
fi
