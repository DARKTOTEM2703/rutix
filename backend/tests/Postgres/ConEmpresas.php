<?php

namespace Tests\Postgres;

use App\Models\Empresa;
use App\Services\EmpresaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Crear esquemas y usuarios necesita cambios confirmados: aquí no hay RefreshDatabase
 * y cada prueba borra solo lo que creó.
 */
trait ConEmpresas
{
    /** @var list<string> */
    private array $slugs = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Los esquemas por empresa solo existen en Postgres.');
        }
        config(['empresas.conexion' => 'pgsql', 'empresas.conexion_app' => 'pgsql']);
        $this->borrarDirectorioViejo();
    }

    /**
     * El esquema central sobrevive a la corrida anterior, pero `migrate:fresh` borra el registro de sus
     * migraciones y repetir la suite fallaba. Solo actúa en bases de prueba.
     */
    private function borrarDirectorioViejo(): void
    {
        // En una base recién creada (como en CI) la tabla de migraciones todavía no existe.
        $registrado = Schema::hasTable('migrations') && DB::table('migrations')->where('migration', 'like', '%create_empresas_table')->exists();
        if (! $registrado && str_ends_with(DB::getDatabaseName(), '_test')) {
            DB::unprepared('drop schema if exists central cascade');
        }
    }

    protected function tearDown(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            foreach ($this->slugs as $slug) {
                $e = Empresa::query()->where('slug', $slug)->first();
                if ($e) {
                    DB::purge($slug);
                    DB::unprepared("drop schema \"{$e->esquema}\" cascade; drop role \"{$e->usuario_bd}\"");
                    $e->delete();
                }
            }
        }
        parent::tearDown();
    }

    private function crear(string $prefijo): Empresa
    {
        $slug = $prefijo.'_'.bin2hex(random_bytes(3));
        $this->slugs[] = $slug;
        $empresa = app(EmpresaService::class)->crear($slug, ucfirst($prefijo));
        config(["database.connections.{$slug}" => app(EmpresaService::class)->conexionDe($empresa)]);

        return $empresa;
    }
}
