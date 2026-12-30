<?php

namespace App\Services;

use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Enums\TipoPaquete;
use App\Models\Envio;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/** Alta y consulta de envíos. Lo que cambia un envío existente vive en OperacionEnvioService. */
class EnvioService
{
    public function __construct(
        private readonly CotizacionService $cotizaciones,
        private readonly UsuarioService $usuarios,
    ) {}

    /**
     * @param  array{estado?: string|null, buscar?: string|null}  $filtros
     * @return LengthAwarePaginator<int, Envio>
     */
    public function listar(User $usuario, array $filtros): LengthAwarePaginator
    {
        return Envio::query()
            ->visiblesPara($usuario)
            ->with('repartidor:id,name')
            ->when($filtros['estado'] ?? null, fn ($q, $estado) => $q->where('estado', $estado))
            ->when($filtros['buscar'] ?? null, fn ($q, $t) => $q->where(fn ($w) => $w
                ->where('numero_rastreo', strtoupper($t))
                ->orWhereLike('contacto_nombre', '%'.addcslashes($t, '%_\\').'%')))
            ->latest()->latest('id')
            ->paginate(20);
    }

    /**
     * Lo que el repartidor lleva o está por entregar: primero lo urgente y luego lo asignado antes.
     *
     * @return Collection<int, Envio>
     */
    public function rutaDe(User $repartidor): Collection
    {
        return Envio::query()->where('repartidor_id', $repartidor->id)
            ->whereIn('estado', [EstadoEnvio::CargadoCamion, EstadoEnvio::EnTransito, EstadoEnvio::EnRuta, EstadoEnvio::IntentoFallido])
            ->orderByDesc('urgente')->orderBy('asignado_en')->orderBy('id')
            ->limit(50)->get();
    }

    /** @return list<array{clave: string, etiqueta: string, total: int}> */
    public function totalesPorEstado(User $usuario): array
    {
        $conteos = Envio::query()->visiblesPara($usuario)
            ->toBase()->selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return array_map(fn (EstadoEnvio $e) => [
            'clave' => $e->value, 'etiqueta' => $e->etiqueta(), 'total' => (int) ($conteos[$e->value] ?? 0),
        ], EstadoEnvio::cases());
    }

    /** @return Collection<int, Envio> */
    public function recientesDe(User $cliente): Collection
    {
        return Envio::query()->select(['id', 'numero_rastreo', 'estado', 'created_at'])
            ->where('cliente_id', $cliente->id)->latest()->latest('id')->limit(5)->get();
    }

    /** Para el rastreo público: solo carga estados y fechas, nunca datos personales. */
    public function buscarParaRastreo(string $numero): ?Envio
    {
        return Envio::query()->select(['id', 'numero_rastreo', 'estado'])
            ->with('eventos:id,envio_id,estado,created_at')
            ->where('numero_rastreo', strtoupper($numero))->first();
    }

    /** @param array<string, mixed> $datos Datos ya validados por GuardarEnvioRequest */
    public function cotizar(array $datos): Cotizacion
    {
        return $this->cotizaciones->cotizar(
            $datos['origen'], $datos['destino'], TipoPaquete::from($datos['tipo_paquete']), (float) $datos['peso_kg'],
            $datos['valor_declarado_centavos'], $datos['asegurado'], $datos['urgente'],
        );
    }

    /** @param array<string, mixed> $datos Datos ya validados por GuardarEnvioRequest */
    public function crear(User $cliente, array $datos, ?UploadedFile $imagen = null): Envio
    {
        // Se cotiza fuera de la transacción: consulta servicios externos.
        $cotizacion = $this->cotizar($datos);
        // store() asigna nombre aleatorio y extensión según el contenido real.
        $ruta = $imagen?->store('paquetes', 'local') ?: null;

        try {
            return DB::transaction(function () use ($datos, $cliente, $cotizacion, $ruta) {
                $envio = new Envio($datos);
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

    /**
     * Lo que el usuario puede hacer con el envío: la interfaz solo pinta lo que el servidor ya autorizó.
     *
     * @return array<string, mixed>
     */
    public function accionesPara(User $usuario, Envio $envio): array
    {
        $porPagar = $envio->estado_pago === EstadoPago::Pendiente && $envio->estado !== EstadoEnvio::Cancelado;

        return [
            'estados' => array_values(array_map(
                fn (EstadoEnvio $e) => ['clave' => $e->value, 'etiqueta' => $e->etiqueta()],
                array_filter($envio->estado->siguientes(), fn (EstadoEnvio $e) => $e !== EstadoEnvio::Entregado && $usuario->can('cambiarEstado', [$envio, $e])),
            )),
            'pagar' => $porPagar && $usuario->can('pagar', $envio),
            'cobrar' => $porPagar && $usuario->can('finanzas.registrar_pagos'),
            'entregar' => $envio->estado === EstadoEnvio::EnRuta && $usuario->can('entregar', $envio),
            'reenviar_pin' => $envio->estado === EstadoEnvio::EnRuta && $usuario->can('reenviarPin', $envio),
            'reembolsar' => $envio->estado_pago === EstadoPago::PorReembolsar && $usuario->can('finanzas.registrar_pagos'),
            'ubicar' => $usuario->can('ubicar', $envio),
            'repartidores' => $usuario->can('asignar', $envio) ? $this->usuarios->repartidoresActivos() : null,
        ];
    }
}
