<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IdentifiantsConnexion extends Notification
{
    use Queueable;

    public function __construct(
        protected string $setPasswordUrl,
        protected string $loginUrl,
        protected int $expireMinutes,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Accès à la plateforme Gestion des Fonds — DGTCP')
            ->markdown('emails.identifiants-connexion', [
                'user' => $notifiable,
                'setPasswordUrl' => $this->setPasswordUrl,
                'loginUrl' => $this->loginUrl,
                'expireMinutes' => $this->expireMinutes,
            ]);
    }
}
