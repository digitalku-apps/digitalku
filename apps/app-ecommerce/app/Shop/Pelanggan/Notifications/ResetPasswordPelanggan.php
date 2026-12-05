<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Notifications;

use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Support\Url;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Password reset link for a store account. */
class ResetPasswordPelanggan extends Notification
{
    public function __construct(#[\SensitiveParameter] public readonly string $token) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        assert($notifiable instanceof Customer);
        $menit = (int) config('auth.passwords.customers.expire', 60);

        return (new MailMessage)
            ->subject(__('shop::shop.akun.mail.reset_subject'))
            ->greeting(__('shop::shop.akun.mail.halo', ['nama' => $notifiable->nama]))
            ->line(__('shop::shop.akun.mail.reset_intro'))
            ->action(__('shop::shop.akun.mail.reset_tombol'), Url::to('akun.reset', ['token' => $this->token]).'?email='.urlencode($notifiable->email))
            ->line(__('shop::shop.akun.mail.kedaluwarsa', ['menit' => $menit]))
            ->line(__('shop::shop.akun.mail.abaikan'));
    }
}
