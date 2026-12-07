<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Support\Url;
use App\News\Taksonomi\Models\Category;
use Illuminate\Http\Response;

/** RSS 2.0 feeds: all articles and per section (spec 40 §1 SEO). */
class FeedController
{
    public function __construct(private readonly Portal $portal) {}

    public function semua(): Response
    {
        return $this->feed(null);
    }

    public function rubrik(string $rubrik): Response
    {
        return $this->feed(Category::query()->aktif()->where('slug', $rubrik)->firstOrFail());
    }

    private function feed(?Category $c): Response
    {
        $q = $this->portal->tayang()->where('noindex', false)->latest('diterbitkan_at')->limit(30);
        if ($c !== null) {
            $q->whereIn('category_id', Portal::rubrikDanAnak($c));
        }
        $nama = (string) setting('general.identity.name', config('app.name'));

        $xml = view('news::feed.rss', [
            'judul' => $c !== null ? $c->nama.' — '.$nama : $nama,
            'tautan' => $c !== null ? Url::to('rubrik', ['rubrik' => $c->slug]) : Url::to('home'),
            'self' => $c !== null ? Url::to('rss.rubrik', ['rubrik' => $c->slug]) : Url::to('rss'),
            'deskripsi' => $c?->deskripsi ?: (setting('berita.media.tagline') ?: $nama),
            'artikel' => $q->get(),
        ])->render();

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
