<?php

namespace App\Integrations;

use App\Services\CupoDistancias;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** La clave se usa solo en el servidor; nunca llega al navegador. */
class DistanciaLocationIq implements CalculadorDistancia
{
    public function __construct(private readonly ?string $clave, private readonly CupoDistancias $cupo) {}

    public function kilometros(string $origen, string $destino): ?float
    {
        if (! $this->clave) {
            return null;
        }

        $cache = 'distancia:'.hash('sha256', mb_strtolower($origen.'|'.$destino));
        $guardada = Cache::get($cache);
        if (is_numeric($guardada)) {
            return (float) $guardada;
        }
        if (! $this->cupo->consumir()) {
            return null;
        }

        try {
            $a = $this->coordenadas($origen);
            $b = $this->coordenadas($destino);
            $metros = Http::timeout(5)->connectTimeout(3)
                ->get("https://router.project-osrm.org/route/v1/driving/{$a};{$b}", ['overview' => 'false'])
                ->throw()->json('routes.0.distance');
        } catch (Throwable $e) {
            // Sin el mensaje original: podría incluir la URL con la clave y la dirección.
            Log::warning('No se pudo calcular la distancia', ['tipo' => $e::class]);

            return null;
        }

        if (! is_numeric($metros)) {
            return null;
        }

        $km = round((float) $metros / 1000, 2);
        Cache::put($cache, $km, now()->addDays(30));

        return $km;
    }

    private function coordenadas(string $direccion): string
    {
        $lugar = Http::timeout(5)->connectTimeout(3)
            ->get('https://us1.locationiq.com/v1/search', ['key' => $this->clave, 'q' => $direccion, 'format' => 'json', 'limit' => 1])
            ->throw()->json('0');

        if (! is_array($lugar) || ! is_numeric($lugar['lon'] ?? null) || ! is_numeric($lugar['lat'] ?? null)) {
            throw new \UnexpectedValueException('Dirección sin coordenadas');
        }

        return (float) $lugar['lon'].','.(float) $lugar['lat'];
    }
}
