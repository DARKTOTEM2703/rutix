<?php

namespace App\Services;

use App\Enums\DocumentoExpediente;
use App\Enums\EstadoCuenta;
use App\Models\Expediente;
use App\Models\Repartidor;
use App\Models\User;
use App\Notifications\ExpedienteDevuelto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Documentos del repartidor: envío, revisión y aprobación. */
class ExpedienteService
{
    /**
     * @param  array<string, mixed>  $datos  Datos ya validados por GuardarExpedienteRequest
     * @param  array<string, UploadedFile>  $archivos  Por nombre de DocumentoExpediente
     */
    public function enviar(User $usuario, array $datos, array $archivos): Expediente
    {
        $nuevas = [];

        try {
            foreach ($archivos as $documento => $archivo) {
                // store() asigna nombre aleatorio y extensión según el contenido real. Disco privado.
                $nuevas[$documento] = $archivo->store('expedientes', 'local') ?: throw new \RuntimeException('No se pudo guardar el archivo');
            }

            [$expediente, $viejas] = DB::transaction(function () use ($usuario, $datos, $nuevas) {
                $repartidor = Repartidor::query()->where('user_id', $usuario->id)->lockForUpdate()->firstOrFail();
                if ($repartidor->estado !== EstadoCuenta::Pendiente) {
                    throw new ReglaDeNegocio('Tu expediente ya fue aprobado. Pide a un administrador que lo devuelva para cambiarlo.');
                }

                $expediente = $repartidor->expediente ?? new Expediente;
                $viejas = array_values(array_intersect_key($expediente->getAttributes(), $nuevas));
                $expediente->fill(Arr::except($datos, 'placa'))->forceFill([
                    ...$nuevas,
                    'repartidor_id' => $repartidor->id,
                    'consentimiento_en' => now(),
                    'enviado_en' => now(),
                    'revisado_en' => null,
                    'revisado_por' => null,
                    'motivo_devolucion' => null,
                ])->save();
                $repartidor->update(['vehiculo' => $expediente->tipo_vehiculo->etiqueta(), 'placa' => $datos['placa']]);

                return [$expediente, $viejas];
            });
        } catch (Throwable $e) {
            Storage::disk('local')->delete(array_values($nuevas));
            throw $e;
        }

        Storage::disk('local')->delete($viejas);

        return $expediente->refresh();
    }

    /** Lo regresa al repartidor para corregirlo. Mientras tanto no puede operar envíos. */
    public function devolver(User $usuario, User $actor, string $motivo): void
    {
        DB::transaction(function () use ($usuario, $actor, $motivo) {
            $repartidor = Repartidor::query()->where('user_id', $usuario->id)->lockForUpdate()->firstOrFail();
            $expediente = $repartidor->expediente ?? throw new ReglaDeNegocio('El repartidor aún no envía su expediente.');
            if ($repartidor->estado === EstadoCuenta::Suspendido) {
                throw new ReglaDeNegocio('La cuenta está suspendida.');
            }

            $expediente->forceFill(['motivo_devolucion' => $motivo, 'revisado_en' => now(), 'revisado_por' => $actor->id])->save();
            $repartidor->forceFill(['estado' => EstadoCuenta::Pendiente])->save();
            $usuario->notify(new ExpedienteDevuelto($motivo));
        });
    }

    /** Debe llamarse dentro de la transacción que activa la cuenta. */
    public function aprobar(User $usuario, User $actor, ?string $revisado): void
    {
        $repartidor = Repartidor::query()->where('user_id', $usuario->id)->lockForUpdate()->firstOrFail();
        $expediente = $repartidor->expediente ?? throw new ReglaDeNegocio('El repartidor aún no envía su expediente.');
        if ($expediente->motivo_devolucion !== null) {
            throw new ReglaDeNegocio('El expediente se devolvió y el repartidor aún no lo corrige.');
        }
        if ($repartidor->estado === EstadoCuenta::Pendiente && ! ($revisado && $expediente->enviado_en->equalTo($revisado))) {
            throw new ReglaDeNegocio('El repartidor cambió su expediente mientras lo revisabas. Recarga la página y revísalo de nuevo.');
        }
        if ($expediente->licenciaVencida()) {
            throw new ReglaDeNegocio('La licencia del repartidor está vencida.');
        }

        $expediente->forceFill(['revisado_en' => now(), 'revisado_por' => $actor->id])->save();
    }

    /** Ruta en el disco privado, o null si el archivo no existe. */
    public function rutaDocumento(User $usuario, DocumentoExpediente $documento): ?string
    {
        $ruta = $usuario->repartidor?->expediente?->rutaDe($documento);

        return $ruta && Storage::disk('local')->exists($ruta) ? $ruta : null;
    }
}
