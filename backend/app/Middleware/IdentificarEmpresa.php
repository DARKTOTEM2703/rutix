<?php

namespace App\Middleware;

use App\Services\ContextoEmpresa;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * `acme.dominio` entra a la empresa acme. Sin `EMPRESAS_DOMINIO`, o fuera de un subdominio,
 * todo sigue igual que en la instalación de una sola empresa.
 */
class IdentificarEmpresa
{
    public function __construct(private readonly ContextoEmpresa $contexto) {}

    public function handle(Request $request, Closure $next): Response
    {
        $dominio = (string) config('empresas.dominio');
        // getHost solo atiende X-Forwarded-Host si viene de un proxy declarado.
        $host = $request->getHost();
        if ($dominio === '' || ! str_ends_with($host, ".{$dominio}")) {
            return $next($request);
        }

        $empresa = $this->contexto->buscar(substr($host, 0, -strlen($dominio) - 1));
        abort_unless($empresa !== null, 404, 'No encontramos esa empresa.');

        $this->contexto->entrar($empresa);
        try {
            return $next($request);
        } finally {
            $this->contexto->salir();
        }
    }
}
