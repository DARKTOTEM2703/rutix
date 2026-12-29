<?php

namespace App\Services\Notificaciones;

use App\Models\Enums\EstadoEnvio;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EnvioActualizado extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $rastreo, public readonly EstadoEnvio $estado) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Envío {$this->rastreo}: {$this->estado->etiqueta()}")
            ->greeting('Hola')
            ->line("Tu envío {$this->rastreo} cambió a: {$this->estado->etiqueta()}.")
            ->action('Ver envío', config('app.frontend_url')."/envios/{$this->rastreo}")
            ->salutation('Saludos');
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return ['rastreo' => $this->rastreo, 'estado' => $this->estado->value];
    }
}
