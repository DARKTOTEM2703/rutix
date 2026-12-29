<?php

return [
    'prefijo_rastreo' => env('ENVIOS_PREFIJO', 'RUTIX'),
    'pin_intentos_maximos' => 5,

    // Tarifas en pesos, tomadas de js/calculadorCosto.js del sistema anterior.
    'tarifas' => [
        'base' => 50,
        'por_km' => 10,
        'por_kg' => 5,
        'por_kg_sin_distancia' => 15,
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
