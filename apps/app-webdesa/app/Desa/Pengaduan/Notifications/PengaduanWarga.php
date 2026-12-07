<?php

declare(strict_types=1);

namespace App\Desa\Pengaduan\Notifications;

use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Support\Url;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail to the reporter (only when they gave an address): the complaint got a response. */
class PengaduanWarga extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Pengaduan $pengaduan) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $t = fn (string $k) => __('desa::desa.pengaduan.notify.'.$k, ['judul' => $this->pengaduan->judul, 'kode' => $this->pengaduan->kode, 'status' => $this->pengaduan->statusLabel()]);

        return (new MailMessage)->subject($t('warga_title'))->line($t('warga_body'))
            ->action($t('cek_status'), Url::to('pengaduan.status').'?kode='.$this->pengaduan->kode);
    }
}
