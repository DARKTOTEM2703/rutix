<?php

return [
    // `acme.{dominio}` entra a la empresa acme. Vacío: instalación de una sola empresa.
    'dominio' => env('EMPRESAS_DOMINIO', ''),
    // Conexión con permiso de crear esquemas y usuarios. Sin pooler: es para altas y migraciones.
    'conexion' => env('EMPRESAS_CONEXION', 'pgsql_directa'),
    // Conexión de la que cada empresa toma servidor y base; el usuario y el esquema son suyos.
    'conexion_app' => env('EMPRESAS_CONEXION_APP', 'pgsql'),
];
