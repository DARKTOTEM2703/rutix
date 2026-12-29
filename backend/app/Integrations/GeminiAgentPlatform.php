<?php

namespace App\Integrations;

use Google\Auth\ApplicationDefaultCredentials;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Gemini en Agent Platform de Google Cloud. Usa la identidad del servidor: no hay clave que guardar. */
class GeminiAgentPlatform implements ModeloLenguaje
{
    public function __construct(
        private readonly string $proyecto,
        private readonly string $region,
        private readonly string $modelo,
        private readonly int $tokensRespuesta,
    ) {}

    public function responder(string $instrucciones, array $contenidos, array $herramientas): array
    {
        $host = $this->region === 'global' ? 'aiplatform.googleapis.com' : "{$this->region}-aiplatform.googleapis.com";
        $url = "https://{$host}/v1/projects/{$this->proyecto}/locations/{$this->region}/publishers/google/models/{$this->modelo}:generateContent";

        try {
            $partes = Http::withToken($this->token())->timeout(20)->connectTimeout(5)->post($url, [
                'systemInstruction' => ['parts' => [['text' => $instrucciones]]],
                'contents' => $contenidos,
                'tools' => [['functionDeclarations' => $herramientas]],
                'generationConfig' => ['maxOutputTokens' => $this->tokensRespuesta, 'thinkingConfig' => ['thinkingLevel' => 'MINIMAL']],
            ])->throw()->json('candidates.0.content.parts');
        } catch (Throwable $e) {
            // Sin el mensaje original: puede incluir lo que escribió la persona.
            throw new \RuntimeException('Agent Platform no respondió: '.$e::class.' '.$e->getCode());
        }

        return is_array($partes) ? array_values($partes) : [];
    }

    private function token(): string
    {
        // El token dura una hora; se renueva antes. Se guarda cifrado porque la caché vive en la base.
        $guardado = Cache::get('asistente:token');
        if (is_string($guardado)) {
            return decrypt($guardado);
        }

        $token = (string) (ApplicationDefaultCredentials::getCredentials('https://www.googleapis.com/auth/cloud-platform')->fetchAuthToken()['access_token'] ?? '');
        Cache::put('asistente:token', encrypt($token), now()->addMinutes(45));

        return $token;
    }
}
