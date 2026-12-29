<?php

namespace App\Acciones;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Enums\TipoPaquete;
use App\Models\Envio;
use App\Models\User;
use App\Services\CotizacionService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CrearEnvio
{
    public function __construct(private readonly CotizacionService $cotizador) {}

    /** @param array<string, mixed> $datos Datos ya validados por GuardarEnvioRequest */
    public function __invoke(User $cliente, array $datos, ?UploadedFile $imagen = null): Envio
    {
        $envio = new Envio($datos);
        // Se cotiza fuera de la transacción: consulta servicios externos.
        $cotizacion = $this->cotizador->cotizar(
            $envio->origen, $envio->destino, TipoPaquete::from($datos['tipo_paquete']), (float) $datos['peso_kg'],
            (int) $envio->valor_declarado_centavos, (bool) $envio->asegurado, (bool) $envio->urgente,
        );
        // store() asigna nombre aleatorio y extensión según el contenido real.
        $ruta = $imagen?->store('paquetes', 'local') ?: null;

        try {
            return DB::transaction(function () use ($envio, $cliente, $cotizacion, $ruta) {
                $envio->forceFill([
                    'numero_rastreo' => Str::limit(config('envios.prefijo_rastreo'), 7, '').'-'.Str::upper(Str::random(12)),
                    'cliente_id' => $cliente->id,
                    'costo_centavos' => $cotizacion->centavos,
                    'distancia_km' => $cotizacion->distanciaKm,
                    'imagen' => $ruta,
                    'estado' => EstadoEnvio::Procesando,
                    'estado_pago' => EstadoPago::Pendiente,
                ])->save();
                $envio->registrarEvento($cliente, 'Envío registrado');

                return $envio;
            });
        } catch (Throwable $e) {
            if ($ruta) {
                Storage::disk('local')->delete($ruta);
            }
            throw $e;
        }
    }
}
