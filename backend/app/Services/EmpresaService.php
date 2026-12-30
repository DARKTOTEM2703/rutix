<?php

namespace App\Services;

use App\Models\Empresa;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Database\Connection;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Alta y migración de empresas. El usuario de cada una solo puede leer y escribir
 * las filas de su propio esquema: no crea ni borra tablas, y no ve las de otras.
 */
class EmpresaService
{
    private const ADMIN = 'empresa_admin';

    public function crear(string $slug, string $nombre): Empresa
    {
        // Va dentro de identificadores SQL: solo letras minúsculas, números y guion bajo.
        if (! preg_match('/^[a-z][a-z0-9_]{1,29}$/', $slug)) {
            throw new ReglaDeNegocio('El identificador debe tener de 2 a 30 caracteres: minúsculas, números o guion bajo, y empezar con letra.');
        }
        $this->prepararDirectorio();
        if (Empresa::query()->where('slug', $slug)->exists()) {
            throw new ReglaDeNegocio("Ya existe la empresa «{$slug}».");
        }

        $esquema = "e_{$slug}";
        $central = $this->central();
        // Los usuarios son comunes a todo el servidor: el sufijo evita choques entre bases.
        $usuario = $esquema.'_'.substr(md5($central->getDatabaseName()), 0, 6);
        $clave = Str::password(32, symbols: false);
        if ($central->selectOne('select 1 from information_schema.schemata where schema_name = ?', [$esquema])) {
            throw new ReglaDeNegocio("El esquema «{$esquema}» ya existe y no está registrado. Revísalo antes de continuar.");
        }

        try {
            $central->unprepared("create role \"{$usuario}\" login password '{$clave}'");
            $central->unprepared("create schema \"{$esquema}\"");
            $central->unprepared("grant usage on schema \"{$esquema}\" to \"{$usuario}\"");
            // Antes de migrar, para que las tablas nazcan con el permiso.
            $central->unprepared("alter default privileges in schema \"{$esquema}\" grant select, insert, update, delete on tables to \"{$usuario}\"");
            $central->unprepared("alter default privileges in schema \"{$esquema}\" grant usage, select on sequences to \"{$usuario}\"");
            $base = str_replace('"', '""', $central->getDatabaseName());
            $central->unprepared("alter role \"{$usuario}\" in database \"{$base}\" set search_path to \"{$esquema}\"");

            $this->migrarEsquema($esquema);

            return Empresa::query()->create(['slug' => $slug, 'nombre' => $nombre, 'esquema' => $esquema, 'usuario_bd' => $usuario, 'clave_bd' => $clave]);
        } catch (Throwable $e) {
            $this->deshacer($esquema, $usuario);
            throw $e;
        }
    }

    /** Se ejecuta en cada versión nueva: aplica las migraciones pendientes a todas las empresas. */
    public function migrarTodas(): int
    {
        $this->prepararDirectorio();
        $empresas = Empresa::query()->orderBy('slug')->get();
        $empresas->each(fn (Empresa $e) => $this->migrarEsquema($e->esquema));

        return $empresas->count();
    }

    /** @return array<string, mixed> Configuración de conexión con el usuario y el esquema de la empresa */
    public function conexionDe(Empresa $empresa): array
    {
        $base = (new ConfigurationUrlParser)->parseConfiguration(config('database.connections.'.config('empresas.conexion_app')));

        return [...$base, 'url' => null, 'username' => $empresa->usuario_bd, 'password' => $empresa->clave_bd, 'search_path' => $empresa->esquema];
    }

    private function central(): Connection
    {
        return DB::connection(config('empresas.conexion'));
    }

    private function prepararDirectorio(): void
    {
        $this->artisan('migrate', ['--database' => config('empresas.conexion'), '--path' => 'database/migrations/central']);
    }

    private function migrarEsquema(string $esquema): void
    {
        config(['database.connections.'.self::ADMIN => [...config('database.connections.'.config('empresas.conexion')), 'search_path' => $esquema]]);
        DB::purge(self::ADMIN);

        try {
            $this->artisan('migrate', ['--database' => self::ADMIN]);
            $this->artisan('db:seed', ['--database' => self::ADMIN, '--class' => RolesPermisosSeeder::class]);
        } finally {
            DB::purge(self::ADMIN);
        }
    }

    /** @param array<string, mixed> $opciones */
    private function artisan(string $comando, array $opciones): void
    {
        if (Artisan::call($comando, [...$opciones, '--force' => true]) !== 0) {
            throw new \RuntimeException("Falló {$comando}: ".Artisan::output());
        }
    }

    /** Solo para un alta que falló a medias: borra lo que ella misma creó. */
    private function deshacer(string $esquema, string $usuario): void
    {
        try {
            $this->central()->unprepared("drop schema if exists \"{$esquema}\" cascade");
            $this->central()->unprepared("drop role if exists \"{$usuario}\"");
        } catch (Throwable $e) {
            report($e);
        }
    }
}
