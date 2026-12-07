<?php

declare(strict_types=1);

namespace App\News\Komentar\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To moderators: a summary that comments are waiting (at most hourly, never one per comment). */
class KomentarMenunggu extends DkNotification
{
    public function __construct(public readonly int $jumlah) {}

    public function type(): string
    {
        return 'news.komentar.menunggu';
    }

    public function title(): string
    {
        return __('news::news.komentar.notify.title');
    }

    public function lines(): array
    {
        return [trans_choice('news::news.komentar.notify.body', $this->jumlah, ['n' => $this->jumlah])];
    }

    public function url(): ?string
    {
        return route('dk.news.admin.komentar', ['f' => ['status' => 'menunggu']]);
    }

    public function icon(): string
    {
        return 'message-square';
    }

    public function level(): string
    {
        return 'warning';
    }
}
