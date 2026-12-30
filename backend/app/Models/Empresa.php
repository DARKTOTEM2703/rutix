<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/**
 * Cada empresa tiene su esquema y su usuario de Postgres.
 *
 * @property string $slug
 * @property string $nombre
 * @property string $esquema
 * @property string $usuario_bd
 * @property string $clave_bd
 * @property bool $activa
 * @property string|null $correo
 * @property string|null $logo
 * @property array<string, mixed>|null $tarifas
 */
#[Fillable(['slug', 'nombre', 'esquema', 'usuario_bd', 'clave_bd', 'activa', 'correo', 'logo', 'tarifas'])]
#[Hidden(['clave_bd'])]
class Empresa extends Model
{
    protected $table = 'central.empresas';

    public function getConnectionName(): string
    {
        return config('empresas.conexion');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['clave_bd' => 'encrypted', 'activa' => 'boolean', 'tarifas' => 'array'];
    }
}
