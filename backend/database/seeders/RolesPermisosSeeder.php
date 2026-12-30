<?php

namespace Database\Seeders;

use App\Enums\Rol;
use App\Models\Permiso;
use App\Models\Rol as RolModelo;
use Illuminate\Database\Seeder;

/**
 * Matriz de permisos heredada de `roles_permisos`. Se puede ejecutar varias veces.
 * El super administrador no aparece: Gate::before le concede todo.
 */
class RolesPermisosSeeder extends Seeder
{
    private const ENVIOS = ['envios.ver', 'envios.crear', 'envios.editar', 'envios.asignar_repartidor', 'envios.cambiar_estado', 'envios.ver_todos'];

    private const BODEGA = ['bodega.recibir_paquetes', 'bodega.escanear', 'bodega.cargar_camion', 'bodega.inventario'];

    private const REPARTIDORES = ['repartidores.ver', 'repartidores.aprobar', 'repartidores.suspender', 'repartidores.asignar_envios'];

    private const CLIENTES = ['clientes.ver', 'clientes.activar', 'clientes.soporte'];

    private const DINERO = ['facturas.ver', 'facturas.crear', 'facturas.editar', 'facturas.eliminar', 'facturas.enviar_email', 'finanzas.ver_reportes', 'finanzas.registrar_pagos', 'finanzas.ver_movimientos'];

    private const PWA = ['pwa.escanear', 'pwa.tracking', 'pwa.actualizar_estado'];

    /** @return array<int, list<string>> */
    public static function matriz(): array
    {
        return [
            Rol::Administrador->value => [...self::ENVIOS, 'envios.eliminar', ...self::BODEGA, ...self::REPARTIDORES, ...self::CLIENTES, ...self::DINERO, ...self::PWA, 'sistema.ver_logs', 'sistema.usuarios', 'sistema.empresa'],
            Rol::Cliente->value => ['envios.ver', 'envios.crear', 'pwa.tracking'],
            Rol::Repartidor->value => ['envios.ver', 'envios.cambiar_estado', ...self::PWA],
            Rol::Bodeguista->value => ['envios.ver', 'envios.cambiar_estado', ...self::BODEGA, 'pwa.escanear'],
            Rol::Soporte->value => ['envios.ver', 'envios.cambiar_estado', 'envios.ver_todos', ...self::CLIENTES],
            Rol::Supervisor->value => [...self::ENVIOS, ...self::BODEGA, ...self::REPARTIDORES, ...self::CLIENTES],
            Rol::Contador->value => ['envios.ver_todos', ...self::DINERO],
            Rol::SuperAdmin->value => ['sistema.configuracion', 'sistema.roles'],
        ];
    }

    public function run(): void
    {
        foreach (self::matriz() as $rolId => $claves) {
            $rol = RolModelo::query()->updateOrCreate(['id' => $rolId], ['nombre' => Rol::from($rolId)->etiqueta()]);
            $ids = array_map(fn (string $clave) => Permiso::query()->firstOrCreate(['clave' => $clave])->id, $claves);
            $rol->permisos()->sync($ids);
        }
    }
}
