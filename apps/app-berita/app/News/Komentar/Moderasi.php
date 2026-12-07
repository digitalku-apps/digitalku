<?php

declare(strict_types=1);

namespace App\News\Komentar;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Komentar\Models\Block;
use App\News\Komentar\Models\Comment;
use App\News\Komentar\Notifications\KomentarMenunggu;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

/** Comment rules (spec 40 §7): mode, closing, banned words, blocks, moderation and the moderators' summary notice. */
class Moderasi
{
    public const NONAKTIF = 'nonaktif';

    public const MODERASI = 'moderasi';

    public const LANGSUNG = 'langsung';

    /** At most one "comments are waiting" notice per hour. */
    public const JEDA_KABAR = 3600;

    public static function mode(): string
    {
        $mode = (string) setting('berita.komentar.mode', self::MODERASI);

        return in_array($mode, [self::NONAKTIF, self::MODERASI, self::LANGSUNG], true) ? $mode : self::MODERASI;
    }

    /** Comments are shown at all (site-wide mode on and the article allows them). */
    public function tampil(Article $a): bool
    {
        return self::mode() !== self::NONAKTIF && $a->komentar;
    }

    /** New comments are accepted: shown, live, and not closed after N days. */
    public function terbuka(Article $a): bool
    {
        if (! $this->tampil($a) || ! $a->tayang()) {
            return false;
        }
        $hari = (int) setting('berita.komentar.tutup_hari', 0);

        return $hari <= 0 || $a->diterbitkan_at === null || $a->diterbitkan_at->gt(now()->subDays($hari));
    }

    /** @return list<string> */
    public static function kataTerlarang(): array
    {
        $daftar = preg_split('/[\r\n,]+/', (string) setting('berita.komentar.kata_terlarang', '')) ?: [];

        return array_values(array_filter(array_map(fn ($k) => mb_strtolower(trim($k)), $daftar), fn ($k) => $k !== ''));
    }

    public static function mengandungTerlarang(string $teks): bool
    {
        foreach (self::kataTerlarang() as $kata) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($kata, '/').'(?![\p{L}\p{N}])/iu', $teks) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Store a reader comment and decide its status: blocked → spam (silently), staff → live,
     * "langsung" mode → live unless it has a banned word, otherwise held for moderation.
     *
     * @param  array{nama: string, email: string, isi: string, parent_id?: int|null}  $data
     */
    public function kirim(Article $a, array $data, ?string $ip, ?string $ua, ?User $u = null): Comment
    {
        $email = mb_strtolower(trim($data['email']));
        $status = match (true) {
            Block::terblokir($email, $ip) => Comment::SPAM,
            $u?->can('news.komentar.moderasi') ?? false => Comment::TERBIT,
            self::mode() === self::LANGSUNG && ! self::mengandungTerlarang($data['nama'].' '.$data['isi']) => Comment::TERBIT,
            default => Comment::MENUNGGU,
        };

        $c = Comment::query()->create([
            'article_id' => $a->id, 'parent_id' => $data['parent_id'] ?? null, 'user_id' => $u?->id,
            'nama' => trim($data['nama']), 'email' => $email, 'isi' => trim($data['isi']), 'status' => $status,
            'ip' => $ip, 'user_agent' => $ua !== null ? mb_substr($ua, 0, 255) : null,
        ]);

        if ($status === Comment::MENUNGGU && Cache::add('news.komentar.kabar', true, self::JEDA_KABAR)) {
            $this->kabari();
        }

        return $c;
    }

    /** @param  iterable<Model>  $komentar  comments (anything else is skipped) */
    public function setujui(iterable $komentar): int
    {
        return $this->ubah($komentar, Comment::TERBIT);
    }

    /** @param  iterable<Model>  $komentar  comments (anything else is skipped) */
    public function spam(iterable $komentar): int
    {
        return $this->ubah($komentar, Comment::SPAM);
    }

    public function blokir(string $jenis, string $nilai, User $oleh): void
    {
        $nilai = $jenis === Block::EMAIL ? mb_strtolower(trim($nilai)) : trim($nilai);
        if ($nilai !== '') {
            Block::query()->firstOrCreate(['jenis' => $jenis, 'nilai' => $nilai], ['created_by' => $oleh->id]);
        }
    }

    /** @return Collection<int, User> */
    public function moderator(): Collection
    {
        return User::query()->whereHas('roles')->get()->filter(fn (User $u) => $u->can('news.komentar.moderasi'))->values();
    }

    /** @param  iterable<Model>  $komentar  comments (anything else is skipped) */
    private function ubah(iterable $komentar, string $status): int
    {
        $n = 0;
        foreach ($komentar as $c) {
            if ($c instanceof Comment && $c->status !== $status) {
                $c->update(['status' => $status]);
                $n++;
            }
        }

        return $n;
    }

    private function kabari(): void
    {
        $moderator = $this->moderator();
        if ($moderator->isNotEmpty()) {
            $jumlah = Comment::query()->where('status', Comment::MENUNGGU)->count();
            rescue(fn () => Notification::send($moderator, new KomentarMenunggu($jumlah)));
        }
    }
}
