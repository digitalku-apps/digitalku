<?php

declare(strict_types=1);

namespace App\Siakad\Pmb\Notifications;

use App\Siakad\Pmb\Models\Pendaftar;
use App\Siakad\Situs\Publik;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** E-mail to an applicant (no account yet): registration number, or the decision. */
class StatusPendaftaran extends Notification
{
    public function __construct(public readonly Pendaftar $pendaftar) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $p = $this->pendaftar;
        $t = fn (string $k, array $r = []) => __('siakad::siakad.pmb.mail.'.$k, $r);
        $mail = (new MailMessage)->greeting($t('greeting', ['name' => $p->nama]));

        $mail = match ($p->status) {
            Pendaftar::DITERIMA => $mail->subject($t('accepted_subject'))->line($t('accepted', ['prodi' => $p->prodiDiterima?->label() ?? ''])),
            Pendaftar::DITOLAK => $mail->subject($t('refused_subject'))->line($t('refused')),
            default => $mail->subject($t('registered_subject', ['nomor' => $p->nomor]))->line($t('registered', ['nomor' => $p->nomor])),
        };
        if ($p->catatan) {
            $mail->line($p->catatan);
        }

        return $mail->action($t('check'), Publik::url('situs.pmb.status').'?nomor='.urlencode($p->nomor))
            ->line($t('keep_number', ['nomor' => $p->nomor]));
    }
}
