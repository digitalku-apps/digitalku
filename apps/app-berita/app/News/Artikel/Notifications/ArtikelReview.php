<?php

declare(strict_types=1);

namespace App\News\Artikel\Notifications;

use Digitalku\Core\Notifications\DkNotification;

/** To editors: a writer sent an article for review. */
class ArtikelReview extends DkNotification
{
    public function __construct(public readonly int $articleId, public readonly string $judul, public readonly string $pengirim) {}

    public function type(): string
    {
        return 'news.artikel.review';
    }

    public function title(): string
    {
        return __('news::news.artikel.notify.review_title');
    }

    public function lines(): array
    {
        return [__('news::news.artikel.notify.review_body', ['judul' => $this->judul, 'nama' => $this->pengirim])];
    }

    public function url(): ?string
    {
        return route('dk.news.admin.artikel.edit', $this->articleId);
    }

    public function icon(): string
    {
        return 'file-search';
    }

    public function level(): string
    {
        return 'warning';
    }
}
