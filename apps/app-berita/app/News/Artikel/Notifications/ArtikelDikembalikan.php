<?php

declare(strict_types=1);

namespace App\News\Artikel\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To the writer: an editor returned the article with a note. */
class ArtikelDikembalikan extends DkNotification
{
    public function __construct(public readonly int $articleId, public readonly string $judul, public readonly string $catatan) {}

    public function type(): string
    {
        return 'news.artikel.kembali';
    }

    public function title(): string
    {
        return __('news::news.artikel.notify.kembali_title');
    }

    public function lines(): array
    {
        return [__('news::news.artikel.notify.kembali_body', ['judul' => $this->judul]), $this->catatan];
    }

    public function url(): ?string
    {
        return route('dk.news.admin.artikel.edit', $this->articleId);
    }

    public function icon(): string
    {
        return 'undo-2';
    }

    public function level(): string
    {
        return 'warning';
    }
}
