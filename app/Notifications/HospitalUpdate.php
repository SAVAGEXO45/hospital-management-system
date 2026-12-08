<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class HospitalUpdate extends Notification
{
    use Queueable;

    public function __construct(public string $message, public string $section, public bool $mailOnly = false) {}

    public function via(object $notifiable): array
    {
        return $this->mailOnly ? ['mail'] : ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return ['message' => $this->message, 'section' => $this->section];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject('Hospital portal update')
            ->line('There is a new update in your hospital portal. Sign in securely to read it.')
            ->action('Open the portal', route('dashboard'));
    }
}
