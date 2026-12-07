<?php

declare(strict_types=1);

namespace App\News\Statistik;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Komentar\Models\Comment;
use App\News\Situs\Portal;
use Illuminate\Support\Carbon;

/** Newsroom dashboard figures (spec 40 §9): today's output, review queue, readers, most read, output per author. */
class Dasbor
{
    public function __construct(private readonly Pembaca $pembaca) {}

    /** @return array{terbit_hari_ini: int, review: int, komentar: int, pembaca_hari_ini: int, pembaca_7: int} */
    public function ringkasan(): array
    {
        $tz = (string) config('app.timezone');

        return [
            'terbit_hari_ini' => Article::query()->tayang()->where('diterbitkan_at', '>=', Carbon::now($tz)->startOfDay()->utc())->count(),
            'review' => Article::query()->where('status', Article::REVIEW)->count(),
            'komentar' => Comment::query()->where('status', Comment::MENUNGGU)->count(),
            'pembaca_hari_ini' => $this->pembaca->total(1),
            'pembaca_7' => $this->pembaca->total(7),
        ];
    }

    /** @return list<array{judul: string, url: string, edit: string, jumlah: int}> */
    public function terbaca(int $limit = 5, int $hari = 7): array
    {
        return array_map(fn (array $b) => [
            'judul' => $b['article']->judul,
            'url' => Portal::artikelUrl($b['article']),
            'edit' => route('dk.news.admin.artikel.edit', $b['article']),
            'jumlah' => $b['jumlah'],
        ], $this->pembaca->terbaca($limit, $hari));
    }

    /** @return list<array{nama: string, jumlah: int}> */
    public function produksi(int $hari = 30, int $limit = 8): array
    {
        $baris = Article::query()->tayang()->whereNotNull('author_id')
            ->where('diterbitkan_at', '>=', now()->subDays($hari))
            ->groupBy('author_id')->selectRaw('author_id, COUNT(*) as jumlah')->orderByDesc('jumlah')->limit($limit)
            ->toBase()->get();
        $user = User::query()->with('newsAuthor')->whereKey($baris->pluck('author_id'))->get()->keyBy('id');

        return $baris->map(fn ($b) => [
            'nama' => (string) ($user[$b->author_id]->newsAuthor->nama ?? $user[$b->author_id]->name ?? '—'),
            'jumlah' => (int) $b->jumlah,
        ])->values()->all();
    }
}
