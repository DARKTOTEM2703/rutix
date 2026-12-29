<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ExpedienteDevuelto extends Notification implements ShouldQueue, ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly string $motivo) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Corrige tu expediente de repartidor')
            ->greeting('Hola')
            ->line('Revisamos tu expediente y falta corregir algo:')
            ->line($this->motivo)
            ->action('Corregir expediente', config('app.frontend_url').'/expediente')
            ->salutation('Saludos');
    }
}
