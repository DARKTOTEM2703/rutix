<?php

namespace App\Integrations;

interface ModeloLenguaje
{
    /**
     * @param  list<array<string, mixed>>  $contenidos  Conversación en el formato de Gemini
     * @param  list<array<string, mixed>>  $herramientas  Declaraciones de funciones
     * @return list<array<string, mixed>> Partes de la respuesta: `text` o `functionCall`
     *
     * @throws \RuntimeException si el servicio no responde
     */
    public function responder(string $instrucciones, array $contenidos, array $herramientas): array;
}
