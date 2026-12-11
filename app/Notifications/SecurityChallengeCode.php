<?php

namespace App\Notifications;

use App\Enums\SecurityActionPurpose;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class SecurityChallengeCode extends Notification
{
    public function __construct(#[SensitiveParameter] public readonly string $code, public readonly SecurityActionPurpose $purpose) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirm your account security action')
            ->markdown('emails.security-challenge', [
                'greeting' => 'Hello '.$notifiable->first_name.',',
                'code' => $this->code,
                'purposeLabel' => $this->purpose->label(),
            ]);
    }
}