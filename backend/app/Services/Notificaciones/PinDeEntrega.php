<?php

namespace App\Services\Notificaciones;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Cifrada en la cola: el PIN en claro solo existe en el correo. */
class PinDeEntrega extends Notification implements ShouldBeEncrypted, ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $rastreo, public readonly string $pin) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("PIN de entrega del envío {$this->rastreo}")
            ->greeting('Tu paquete va en camino')
            ->line("Entrega este PIN al repartidor solo cuando recibas el paquete: **{$this->pin}**")
            ->salutation('Saludos');
    }
}
