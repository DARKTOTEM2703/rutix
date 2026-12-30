<?php

namespace Tests\Postgres;

use App\Models\Empresa;
use App\Services\EmpresaService;
use App\Services\ReglaDeNegocio;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\DB;

class EmpresaTest extends TestCase
{
    use ConEmpresas;

    private function denegado(string $conexion, string $sql): void
    {
        try {
            DB::connection($conexion)->statement($sql);
            $this->fail("La base permitió: {$sql}");
        } catch (QueryException $e) {
            $this->assertSame('42501', $e->getCode(), $sql);
        }
    }

    public function test_cada_empresa_usa_sus_tablas_y_no_alcanza_las_ajenas(): void
    {
        $a = $this->crear('acme');
        $b = $this->crear('beta');
        $fila = ['name' => 'Ana', 'email' => 'ana@example.com', 'rol_id' => 2, 'estado' => 'activo'];

        // El mismo correo existe en ambas como cuentas distintas.
        foreach ([$a, $b] as $e) {
            $this->assertSame(8, DB::connection($e->slug)->table('roles')->count());
            DB::connection($e->slug)->table('users')->insert($fila);
            $this->assertSame(1, DB::connection($e->slug)->table('users')->count());
        }
        DB::connection($a->slug)->table('users')->delete();
        $this->assertSame(1, DB::connection($b->slug)->table('users')->count());

        $this->denegado($a->slug, "select * from \"{$b->esquema}\".users");
        $this->denegado($a->slug, 'select * from central.empresas');
        // Las tablas de la instalación de una sola empresa, en `public`, tampoco son suyas.
        DB::statement('create table if not exists public.ajena (id int)');
        try {
            $this->denegado($a->slug, 'select * from public.ajena');
        } finally {
            DB::statement('drop table public.ajena');
        }
        $this->denegado($a->slug, 'drop table users');
        $this->denegado($a->slug, 'create table intrusa (id int)');
        $this->assertStringNotContainsString($a->clave_bd, (string) DB::table('central.empresas')->where('slug', $a->slug)->value('clave_bd'));
    }

    public function test_migrar_es_repetible_y_no_admite_nombres_peligrosos_ni_repetidos(): void
    {
        $a = $this->crear('acme');
        $this->assertGreaterThanOrEqual(1, app(EmpresaService::class)->migrarTodas());

        foreach (['A', 'x"; drop schema public; --', 'a', $a->slug] as $slug) {
            try {
                app(EmpresaService::class)->crear($slug, 'x');
                $this->fail("Aceptó «{$slug}»");
            } catch (ReglaDeNegocio) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
