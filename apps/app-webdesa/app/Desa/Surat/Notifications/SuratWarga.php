<?php

declare(strict_types=1);

namespace App\Desa\Surat\Notifications;

use App\Desa\Support\Url;
use App\Desa\Surat\Models\Surat;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail to the resident (only when they gave an address): letter finished or refused. No personal data in the mail. */
class SuratWarga extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Surat $surat) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $t = fn (string $k, array $r = []) => __('desa::desa.surat.notify.'.$k, $r + ['jenis' => $this->surat->jenis->nama, 'kode' => $this->surat->kode]);
        $mail = (new MailMessage)->subject($t($this->surat->status === Surat::SELESAI ? 'warga_selesai_title' : 'warga_tolak_title'))
            ->line($t($this->surat->status === Surat::SELESAI ? 'warga_selesai_body' : 'warga_tolak_body'));
        if ($this->surat->status === Surat::DITOLAK && $this->surat->alasan_tolak) {
            $mail->line($t('alasan', ['alasan' => $this->surat->alasan_tolak]));
        }

        return $mail->action($t('cek_status'), Url::to('layanan.status').'?kode='.$this->surat->kode);
    }
}
