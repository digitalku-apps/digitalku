<?php

declare(strict_types=1);

namespace App\Shop\Pesanan\Notifications;

use App\Shop\Pesanan\Models\Order;
use App\Shop\Pesanan\Pesanan;
use App\Shop\Support\Rupiah;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Email to the buyer when an order is placed or changes status. */
class StatusPesanan extends Notification
{
    public function __construct(public readonly int $orderId, public readonly ?string $catatan = null) {}

    /** @return list<string> */
    public function via(mixed $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(mixed $notifiable): MailMessage
    {
        $o = Order::query()->with('items')->findOrFail($this->orderId);
        $t = fn (string $k, array $r = []) => __('shop::shop.pesanan.mail.'.$k, $r + ['nomor' => $o->nomor]);
        $baru = $o->histories()->count() <= 1;

        $mail = (new MailMessage)
            ->subject($baru ? $t('subject_baru') : $t('subject_status', ['status' => $o->statusLabel()]))
            ->greeting(__('shop::shop.akun.mail.halo', ['nama' => $o->nama]))
            ->line($baru ? $t('intro_baru') : $t('intro_status', ['status' => $o->statusLabel()]));

        if ($this->catatan !== null && $this->catatan !== '') {
            $mail->line($t('catatan', ['catatan' => $this->catatan]));
        }
        foreach ($o->items as $item) {
            $mail->line('• '.$item->namaLengkap().' × '.$item->qty.' — '.Rupiah::format($item->subtotal));
        }
        $mail->line($t('total', ['total' => Rupiah::format($o->total)]));

        if ($o->status === Order::MENUNGGU_BAYAR && $o->metode_bayar === Order::TRANSFER) {
            $mail->line($t('transfer', ['batas' => $o->batas_bayar_at?->timezone((string) setting('general.regional.timezone', config('app.timezone')))->translatedFormat('j F Y H:i')]));
            foreach (Pesanan::rekening() as $r) {
                $mail->line('• '.$r);
            }
        }
        if ($o->status === Order::DIKIRIM && $o->resi) {
            $mail->line($t('resi', ['resi' => $o->resi, 'kurir' => $o->pengiriman_label]));
        }

        return $mail->action($t('lihat'), $o->url());
    }
}
