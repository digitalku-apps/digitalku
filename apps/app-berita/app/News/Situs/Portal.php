<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Artikel\Models\Article;
use App\News\Halaman\Models\Page;
use App\News\Penulis\Models\Author;
use App\News\Statistik\Pembaca;
use App\News\Support\Url;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\Localization\Locales;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Ready-made data for news themes (spec 40 §11): the shared `$portal` array
 * every page gets, article cards and URLs. Themes never query the database.
 */
class Portal
{
    /** Slugs a section may not use: they belong to other frontend routes. */
    public const RESERVED = ['admin', 'api', 'berita', 'cari', 'halaman', 'iklan', 'indeks', 'install', 'komentar', 'kontak', 'livewire', 'penulis',
        'robots', 'rss', 'sitemap', 'storage', 'tag', 'topik', 'up', 'unduh', 'feed', 'amp', 'baca'];

    /** @var array<string, mixed>|null */
    private ?array $portal = null;

    /**
     * Shared data for every theme page (computed once per request).
     *
     * @return array<string, mixed>
     */
    public function portal(): array
    {
        if ($this->portal !== null) {
            return $this->portal;
        }
        $rubrik = Category::query()->aktif()->orderBy('urutan')->orderBy('nama')->get();

        return $this->portal = [
            'nama' => (string) setting('general.identity.name', config('app.name')),
            'tagline' => self::tagline(),
            'tautan' => [
                'beranda' => Url::to('home'),
                'cari' => Url::to('cari'),
                'indeks' => Url::to('indeks'),
                'kontak' => Url::to('kontak'),
                'rss' => Url::to('rss'),
            ],
            'rubrik' => $rubrik->whereNull('parent_id')->where('tampil_menu', true)->map(fn (Category $c) => $this->rubrikData($c) + [
                'anak' => $rubrik->where('parent_id', $c->id)->where('tampil_menu', true)->map(fn (Category $a) => $this->rubrikData($a))->values()->all(),
            ])->values()->all(),
            'breaking' => $this->tayang()->where('breaking', true)->where('diterbitkan_at', '>=', now()->subDays(2))
                ->latest('diterbitkan_at')->limit(5)->get(['id', 'judul', 'slug', 'category_id', 'diterbitkan_at'])
                ->map(fn (Article $a) => ['judul' => $a->judul, 'url' => self::artikelUrl($a)])->all(),
            'halaman' => Page::query()->terbit()->where('tampil_menu', true)->orderBy('urutan')->get(['judul', 'slug'])
                ->map(fn (Page $p) => ['judul' => $p->judul, 'url' => Url::to('halaman', ['slug' => $p->slug])])->all(),
            'tampil_dibaca' => (bool) setting('berita.redaksi.tampil_dibaca', false),
            'tanggal' => Carbon::now(self::zona())->translatedFormat('l, j F Y'),
        ];
    }

    /** @return Builder<Article> live articles with what a card needs */
    public function tayang(): Builder
    {
        return Article::query()->tayang()->with(['category.parent', 'author.newsAuthor']);
    }

    /** @return array{nama: string, url: string, warna: string|null} */
    public function rubrikData(Category $c): array
    {
        return ['nama' => $c->nama, 'url' => Url::to('rubrik', ['rubrik' => $c->slug]), 'warna' => $c->warna];
    }

    /**
     * Article card used in every list.
     *
     * @return array<string, mixed>
     */
    public function kartu(Article $a): array
    {
        $author = $a->byline_tamu ? null : $a->author?->newsAuthor;

        return [
            'id' => $a->id,
            'judul' => $a->judul,
            'url' => self::artikelUrl($a),
            'ringkasan' => $a->ringkasan,
            'tipe' => $a->tipe,
            'gambar' => $a->gambarUrl(),
            'gambar_keterangan' => $a->gambar_keterangan,
            'rubrik' => $a->category !== null ? $this->rubrikData($a->category) : null,
            'penulis' => ($nama = $a->byline()) !== null ? ['nama' => $nama, 'url' => $author !== null ? Url::to('penulis', ['slug' => $author->slug]) : null] : null,
            'waktu' => $a->diterbitkan_at?->toAtomString(),
            'waktu_label' => self::waktu($a->diterbitkan_at),
            'waktu_relatif' => $a->diterbitkan_at?->diffForHumans(),
            'dibaca' => $a->jumlah_baca,
            'breaking' => $a->breaking,
        ];
    }

    /**
     * @param  iterable<Article>  $articles
     * @return list<array<string, mixed>>
     */
    public function kartuList(iterable $articles): array
    {
        return collect($articles)->map(fn (Article $a) => $this->kartu($a))->values()->all();
    }

    /**
     * Paging data for list pages.
     *
     * @param  LengthAwarePaginator<int, Article>  $p
     * @return array{ke: int, dari: int, total: int, sebelum: string|null, berikut: string|null}
     */
    public function halaman(LengthAwarePaginator $p): array
    {
        return ['ke' => $p->currentPage(), 'dari' => $p->lastPage(), 'total' => $p->total(), 'sebelum' => $p->previousPageUrl(), 'berikut' => $p->nextPageUrl()];
    }

    public function perHalaman(): int
    {
        return max(4, (int) setting('berita.redaksi.per_halaman', 12));
    }

    /** Public URL in the format chosen in Settings → News (spec 40 §4). */
    public static function artikelUrl(Article $a, ?string $locale = null): string
    {
        $rubrik = $a->relationLoaded('category') ? $a->category : $a->category()->first();
        if (setting('berita.redaksi.format_url', 'rubrik') === 'rubrik' && $rubrik !== null) {
            return Url::to('artikel', ['rubrik' => $rubrik->slug, 'slug' => $a->slug], $locale);
        }
        $t = ($a->diterbitkan_at ?? $a->created_at ?? now())->copy()->timezone(self::zona());

        return Url::to('artikel.tanggal', ['tahun' => $t->format('Y'), 'bulan' => $t->format('m'), 'tanggal' => $t->format('d'), 'slug' => $a->slug], $locale);
    }

    /** Tagline in the current language (translatable setting: {locale: text}; a plain string is accepted too). */
    public static function tagline(): ?string
    {
        $value = setting('berita.media.tagline');
        if (is_array($value)) {
            $value = $value[app()->getLocale()] ?? $value[Locales::default()] ?? reset($value);
        }

        return is_string($value) && trim($value) !== '' ? $value : null;
    }

    public static function zona(): string
    {
        return (string) setting('general.regional.timezone', config('app.timezone'));
    }

    public static function waktu(?Carbon $t): ?string
    {
        return $t?->copy()->timezone(self::zona())->translatedFormat('j F Y, H:i');
    }

    /**
     * Section ids including its sub-sections.
     *
     * @return list<int>
     */
    public static function rubrikDanAnak(Category $c): array
    {
        return [$c->id, ...Category::query()->where('parent_id', $c->id)->pluck('id')->all()];
    }

    /** @return array{nama: string, url: string, foto: string|null, jabatan: string|null, bio: string|null, sosial: array<string, string>} */
    public function penulisData(Author $p): array
    {
        return ['nama' => $p->nama, 'url' => Url::to('penulis', ['slug' => $p->slug]), 'foto' => $p->fotoUrl(), 'jabatan' => $p->jabatan, 'bio' => $p->bio, 'sosial' => $p->sosial ?? []];
    }

    /** @return array{nama: string, url: string} */
    public function tagData(Tag $t): array
    {
        return ['nama' => $t->nama, 'url' => Url::to('tag', ['slug' => $t->slug])];
    }

    /** @return array{judul: string, url: string, gambar: string|null, deskripsi: string|null} */
    public function topikData(Topic $t): array
    {
        return ['judul' => $t->judul, 'url' => Url::to('topik', ['slug' => $t->slug]), 'gambar' => $t->gambarUrl(), 'deskripsi' => $t->deskripsi];
    }

    /** Rich text that the editor already sanitized when it was saved. */
    public static function html(?string $html): HtmlString
    {
        return new HtmlString((string) $html);
    }

    /** Body with the dateline ("JAKARTA —") opening the first paragraph. */
    public static function denganDateline(?string $html, ?string $dateline): HtmlString
    {
        $html = (string) $html;
        $dateline = trim((string) $dateline);
        if ($dateline === '') {
            return new HtmlString($html);
        }
        $label = '<strong class="dateline">'.e($dateline).'</strong> — ';
        $out = preg_replace_callback('/^(\s*<p\b[^>]*>)/i', fn (array $m) => $m[1].$label, $html, 1, $n);

        return new HtmlString($n > 0 ? (string) $out : '<p>'.$label.'</p>'.$html);
    }

    /**
     * Embed URL for YouTube/Vimeo links, else null.
     */
    public static function embed(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        if (preg_match('#(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,20})#', $url, $m)) {
            return 'https://www.youtube-nocookie.com/embed/'.$m[1];
        }
        if (preg_match('#vimeo\.com/(?:video/)?(\d{5,12})#', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }

    /**
     * Share links for an article.
     *
     * @return array<string, string>
     */
    public static function bagikan(string $url, string $judul): array
    {
        $u = rawurlencode($url);
        $j = rawurlencode($judul);

        return [
            'whatsapp' => "https://wa.me/?text={$j}%20{$u}",
            'facebook' => "https://www.facebook.com/sharer/sharer.php?u={$u}",
            'x' => "https://x.com/intent/post?url={$u}&text={$j}",
            'telegram' => "https://t.me/share/url?url={$u}&text={$j}",
            'email' => "mailto:?subject={$j}&body={$u}",
        ];
    }

    /**
     * Most read over the last 1/7/30 days (daily read aggregates, cached); topped up
     * with the latest articles while there are not enough reads yet.
     *
     * @return Collection<int, Article>
     */
    public function populer(int $limit = 5, int $hari = 7): Collection
    {
        $ids = app(Pembaca::class)->populer($limit, $hari);
        $urut = array_flip($ids);
        $hasil = $ids === [] ? (new Article)->newCollection() : $this->tayang()->whereKey($ids)->get()->sortBy(fn (Article $a) => $urut[$a->id])->values();
        if ($hasil->count() < $limit) {
            $hasil = $hasil->concat($this->tayang()->whereKeyNot($hasil->modelKeys())->latest('diterbitkan_at')->limit($limit - $hasil->count())->get());
        }

        return $hasil->values();
    }
}
