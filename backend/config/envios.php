<?php

return [
    'prefijo_rastreo' => env('ENVIOS_PREFIJO', 'RUTIX'),
    'pin_intentos_maximos' => 5,
    'salidas_a_ruta_por_dia' => 3,

    // Rutas nuevas (no guardadas en caché) que se consultan por día; cada una gasta dos geocodificaciones.
    'consultas_distancia' => [
        'usuario' => (int) env('DISTANCIAS_DIA_USUARIO', 100),
        'ip' => (int) env('DISTANCIAS_DIA_IP', 200),
        'total' => (int) env('DISTANCIAS_DIA_TOTAL', 2000),
    ],
    // Con varias empresas, almacén donde se cuentan los topes comunes.
    'almacen_global' => null,

    // Tarifas en pesos.
    'tarifas' => [
        'base' => 50,
        'por_km' => 10,
        'por_kg' => 5,
        'seguro' => 0.05,
        'recargo_urgente' => 1.25,
        'factor_paquete' => [
            'documento' => 1.0,
            'paquete_pequeno' => 1.2,
            'paquete_mediano' => 1.5,
            'paquete_grande' => 2.0,
            'carga_voluminosa' => 3.0,
        ],
    ],
];
