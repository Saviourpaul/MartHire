<?php

namespace App\Notifications;

use App\Services\PlatformSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use SensitiveParameter;

class VerifyEmailCode extends Notification
{
    use Queueable;

    public function __construct(#[SensitiveParameter] public string $code) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $appName = app(PlatformSettingsService::class)->current()->display_name;
        $minutes = (int) config('auth.verification.expire', 15);

        return (new MailMessage)
            ->subject('Your '.$appName.' verification code')
            ->markdown('emails.verification-code', [
                'code' => $this->code,
                'minutes' => $minutes,
            ]);
    }
}