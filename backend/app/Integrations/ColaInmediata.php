<?php

namespace App\Integrations;

use Illuminate\Contracts\Queue\Job;
use Illuminate\Queue\SyncQueue;
use Throwable;

/**
 * Envía los correos durante la petición, sin un proceso aparte que cobre por estar encendido.
 * Si uno falla se registra, pero no convierte en error una operación que ya se guardó.
 */
class ColaInmediata extends SyncQueue
{
    protected function handleException(Job $queueJob, Throwable $e): void
    {
        try {
            parent::handleException($queueJob, $e);
        } catch (Throwable $fallo) {
            report($fallo);
        }
    }
}
