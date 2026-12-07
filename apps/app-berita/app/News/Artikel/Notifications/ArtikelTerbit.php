<?php

declare(strict_types=1);

namespace App\News\Artikel\Notifications;

use Digitalku\Core\Notifications\DkNotification;
use Illuminate\Support\Carbon;

/** To the writer: the article was published, or scheduled for $jadwal. */
class ArtikelTerbit extends DkNotification
{
    public function __construct(public readonly int $articleId, public readonly string $judul, public readonly ?Carbon $jadwal = null) {}

    public function type(): string
    {
        return 'news.artikel.terbit';
    }

    public function title(): string
    {
        return __($this->jadwal !== null ? 'news::news.artikel.notify.jadwal_title' : 'news::news.artikel.notify.terbit_title');
    }

    public function lines(): array
    {
        $tz = (string) setting('general.regional.timezone', config('app.timezone'));

        return [$this->jadwal !== null
            ? __('news::news.artikel.notify.jadwal_body', ['judul' => $this->judul, 'waktu' => $this->jadwal->copy()->timezone($tz)->translatedFormat('j M Y H:i')])
            : __('news::news.artikel.notify.terbit_body', ['judul' => $this->judul])];
    }

    public function url(): ?string
    {
        return route('dk.news.admin.artikel.edit', $this->articleId);
    }

    public function icon(): string
    {
        return 'send';
    }

    public function level(): string
    {
        return 'success';
    }
}
