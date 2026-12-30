<?php

namespace App\Console\Commands;

use App\Enums\EstadoCuenta;
use App\Enums\EstadoEnvio;
use App\Enums\EstadoPago;
use App\Enums\Rol;
use App\Enums\TipoPaquete;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** Copia los datos del sistema anterior. Solo lee la base antigua y conserva los identificadores. */
class ImportarLegado extends Command
{
    protected $signature = 'legado:importar {--simular : Revisa todo y revierte al final}';

    protected $description = 'Importa usuarios, repartidores, envíos e historial del sistema anterior';

    public function handle(): int
    {
        if (DB::table('users')->exists() || DB::table('envios')->exists()) {
            $this->error('La base destino ya tiene usuarios o envíos. Usa una base vacía con los roles sembrados.');

            return self::FAILURE;
        }

        $viejo = DB::connection('legado');
        DB::beginTransaction();

        try {
            $filas = [
                ['Usuarios', $viejo->table('usuarios')->count(), $this->usuarios($viejo)],
                ['Repartidores', $viejo->table('repartidores')->count(), $this->repartidores($viejo)],
                ['Envíos', $viejo->table('envios')->count(), $this->envios($viejo)],
                ['Historial', $viejo->table('tracking_history')->count(), $this->historial($viejo)],
            ];
            $this->ajustarSecuencias();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->table(['Tabla', 'Origen', 'Importados'], $filas);

        if ($this->option('simular')) {
            DB::rollBack();
            $this->info('Simulación terminada: no se guardó nada.');
        } else {
            DB::commit();
            $this->info('Importación terminada.');
        }

        return self::SUCCESS;
    }

    private function usuarios(Connection $viejo): int
    {
        $n = 0;
        foreach ($viejo->table('usuarios')->orderBy('id')->cursor() as $u) {
            DB::table('users')->insert([
                'id' => $u->id,
                'name' => html_entity_decode($u->nombre_usuario, ENT_QUOTES),
                'email' => Str::lower($u->email),
                'password' => $u->password,
                'google_id' => $u->google_id,
                'rol_id' => Rol::from($u->rol_id ?? Rol::Cliente->value)->value,
                'estado' => EstadoCuenta::from($u->status ?: 'activo')->value,
                'created_at' => $u->created_at,
                'updated_at' => $u->created_at,
            ]);
            $n++;
        }

        return $n;
    }

    private function repartidores(Connection $viejo): int
    {
        $n = 0;
        foreach ($viejo->table('repartidores')->select(['usuario_id', 'telefono', 'vehiculo', 'placa', 'status', 'created_at', 'updated_at'])->orderBy('usuario_id')->cursor() as $r) {
            if (! DB::table('users')->where('id', $r->usuario_id)->exists()) {
                $this->warn("Repartidor omitido: no existe el usuario {$r->usuario_id}.");

                continue;
            }
            DB::table('repartidores')->insert([
                'user_id' => $r->usuario_id, 'telefono' => $r->telefono, 'vehiculo' => $r->vehiculo, 'placa' => $r->placa,
                'estado' => EstadoCuenta::from($r->status)->value, 'created_at' => $r->created_at, 'updated_at' => $r->updated_at,
            ]);
            $n++;
        }

        return $n;
    }

    private function envios(Connection $viejo): int
    {
        $asignaciones = $viejo->table('repartidores_envios')->orderBy('fecha_asignacion')->get()->keyBy('envio_id');
        $usuarios = DB::table('users')->pluck('id')->flip();
        $n = 0;

        foreach ($viejo->table('envios')->orderBy('id')->cursor() as $e) {
            if (! $usuarios->has($e->usuario_id)) {
                $this->warn("Envío {$e->id} omitido: no existe su cliente.");

                continue;
            }
            $tipo = TipoPaquete::tryFrom((string) $e->package_type);
            if (! $tipo) {
                $this->warn("Envío {$e->id}: tipo de paquete desconocido, queda como paquete pequeño.");
            }
            $estado = EstadoEnvio::desdeLegado((string) $e->status);
            $asignado = $asignaciones->get($e->id);
            $texto = fn (?string $t): ?string => $t === null ? null : html_entity_decode($t, ENT_QUOTES);

            DB::table('envios')->insert([
                'id' => $e->id,
                'numero_rastreo' => $e->tracking_number ?: "LEGADO-{$e->id}",
                'cliente_id' => $e->usuario_id,
                'repartidor_id' => $asignado && $usuarios->has($asignado->usuario_id) ? $asignado->usuario_id : null,
                'asignado_en' => $asignado?->fecha_asignacion,
                'contacto_nombre' => $texto($e->name),
                'contacto_email' => $e->email,
                'contacto_telefono' => $texto($e->phone),
                'origen' => $texto($e->origin),
                'destino' => $texto($e->destination),
                'descripcion' => $texto($e->description),
                'notas' => $texto($e->additional_notes),
                'fecha_entrega' => $e->delivery_date === '0000-00-00' ? null : $e->delivery_date,
                'tipo_paquete' => ($tipo ?? TipoPaquete::Pequeno)->value,
                'peso_kg' => $e->weight ?? 0,
                'valor_declarado_centavos' => (int) round((float) $e->value * 100),
                'asegurado' => (bool) $e->insurance,
                'urgente' => (bool) $e->urgent,
                'costo_centavos' => (int) round((float) $e->estimated_cost * 100),
                'estado' => $estado->value,
                'estado_pago' => ($e->estado_pago === 'pagado' ? EstadoPago::Pagado : EstadoPago::Pendiente)->value,
                'pagado_en' => $e->fecha_pago,
                'pin_hash' => $estado === EstadoEnvio::EnRuta && $e->pin_seguro ? Hash::make((string) $e->pin_seguro) : null,
                'lat' => $e->lat,
                'lng' => $e->lng,
                'created_at' => $e->created_at,
                'updated_at' => $e->updated_at ?? $e->created_at,
            ]);
            if ($e->estado_pago === 'pagado') {
                // Finanzas suma los pagos, no los envíos.
                DB::table('pagos')->insert(['envio_id' => $e->id, 'sesion_externa' => "legado-{$e->id}", 'monto_centavos' => (int) round((float) $e->estimated_cost * 100),
                    'estado' => EstadoPago::Pagado->value, 'metodo' => 'legado', 'pagado_en' => $e->fecha_pago ?? $e->created_at, 'created_at' => $e->created_at, 'updated_at' => $e->created_at]);
            }
            $n++;
        }

        return $n;
    }

    private function historial(Connection $viejo): int
    {
        $envios = DB::table('envios')->pluck('id')->flip();
        $usuarios = DB::table('users')->pluck('id')->flip();
        $n = 0;

        foreach ($viejo->table('tracking_history')->orderBy('id')->cursor() as $h) {
            if (! $envios->has($h->envio_id)) {
                $this->warn("Evento {$h->id} omitido: no existe el envío {$h->envio_id}.");

                continue;
            }
            DB::table('eventos_envio')->insert([
                'envio_id' => $h->envio_id,
                'user_id' => $h->created_by !== null && $usuarios->has($h->created_by) ? $h->created_by : null,
                'estado' => EstadoEnvio::desdeLegado($h->status)->value,
                'nota' => trim(implode(' · ', array_filter([$h->location, $h->notes]))) ?: null,
                'created_at' => $h->created_at,
            ]);
            $n++;
        }

        return $n;
    }

    /** Al insertar con id explícito, Postgres no avanza la secuencia. */
    private function ajustarSecuencias(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        foreach (['users', 'envios'] as $tabla) {
            DB::statement("select setval(pg_get_serial_sequence('{$tabla}', 'id'), (select coalesce(max(id), 1) from {$tabla}))");
        }
    }
}
