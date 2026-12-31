<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/** Topes diarios de rutas nuevas: cada una consulta servicios externos con una cuota compartida. */
class CupoDistancias
{
    /** Cuenta una consulta. Devuelve false si la cuenta, la IP o el total ya no tienen cupo. */
    public function consumir(): bool
    {
        $dia = now('America/Mexico_City')->toDateString();
        // Con varias empresas, la IP y el total se cuentan en el almacén común; la cuenta, en el de su empresa.
        $comun = Cache::store(config('envios.almacen_global'));
        $topes = [
            'usuario' => [Cache::store(), 'u'.auth()->id()],
            'ip' => [$comun, 'ip'.request()->ip()],
            'total' => [$comun, 'total'],
        ];

        foreach ($topes as $tipo => [$almacen, $quien]) {
            $clave = "distancias:{$dia}:{$quien}";
            $almacen->add($clave, 0, now()->addDay());
            if ($almacen->increment($clave) > config("envios.consultas_distancia.{$tipo}")) {
                Log::warning('Se alcanzó el tope diario de distancias', ['tope' => $tipo]);

                return false;
            }
        }

        return true;
    }
}
