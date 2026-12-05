<?php

declare(strict_types=1);

namespace App\Shop\Pelanggan\Notifications;

use App\Shop\Pelanggan\Models\Customer;
use App\Shop\Support\Url;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL as UrlFacade;

/** Email verification link for a new store account (signed, 60 minutes). */
class VerifikasiEmailPelanggan extends Notification
{
    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public static function link(Customer $customer): string
    {
        return UrlFacade::temporarySignedRoute(Url::name('akun.verifikasi.cek'), now()->addMinutes(60), Url::params('akun.verifikasi.cek', [
            'id' => $customer->id,
            'hash' => sha1($customer->getEmailForVerification()),
        ]));
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        assert($notifiable instanceof Customer);
        $toko = (string) (setting('general.identity.name') ?: config('app.name'));

        return (new MailMessage)
            ->subject(__('shop::shop.akun.mail.verifikasi_subject', ['toko' => $toko]))
            ->greeting(__('shop::shop.akun.mail.halo', ['nama' => $notifiable->nama]))
            ->line(__('shop::shop.akun.mail.verifikasi_intro', ['toko' => $toko]))
            ->action(__('shop::shop.akun.mail.verifikasi_tombol'), self::link($notifiable))
            ->line(__('shop::shop.akun.mail.kedaluwarsa', ['menit' => 60]))
            ->line(__('shop::shop.akun.mail.abaikan'));
    }
}
