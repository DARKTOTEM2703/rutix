<?php

// Cada respuesta cobra tokens en Google Cloud: los topes limitan el gasto aunque alguien abuse.
return [
    'proyecto' => env('ASISTENTE_PROYECTO'),
    'modelo' => env('ASISTENTE_MODELO', 'gemini-3.1-flash-lite'),
    'region' => env('ASISTENTE_REGION', 'global'),
    // Con varias empresas, almacén donde se cuenta el tope común a todas.
    'almacen_global' => null,
    'mensajes_por_dia' => (int) env('ASISTENTE_MENSAJES_DIA', 200),
    // Reserva una parte del tope para quien sí tiene cuenta.
    'mensajes_anonimos_por_dia' => (int) env('ASISTENTE_MENSAJES_ANONIMOS_DIA', 80),
    'mensajes_por_persona' => (int) env('ASISTENTE_MENSAJES_PERSONA', 20),
    'tokens_respuesta' => 400,
];
