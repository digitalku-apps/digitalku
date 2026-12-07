<?php

declare(strict_types=1);

namespace App\News\Artikel;

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Artikel\Models\Note;
use App\News\Artikel\Models\OldSlug;
use App\News\Artikel\Models\Revision;
use App\News\Artikel\Notifications\ArtikelDikembalikan;
use App\News\Artikel\Notifications\ArtikelReview;
use App\News\Artikel\Notifications\ArtikelTerbit;
use App\News\Situs\Seo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Editorial workflow (spec 40 §4–5): who may see, edit and publish an article,
 * status changes with notes and notifications, revisions and the edit lock.
 */
final class Redaksi
{
    /** An edit lock older than this is considered abandoned. */
    public const KUNCI_MENIT = 2;

    /** Attributes kept in a revision snapshot (besides judul and isi). */
    private const SNAPSHOT = ['tipe', 'slug', 'judul_seo', 'ringkasan', 'gambar', 'gambar_keterangan', 'gambar_kredit', 'galeri', 'video_url',
        'dateline', 'sumber', 'sumber_url', 'category_id', 'author_id', 'byline_tamu', 'headline', 'breaking', 'pilihan', 'disematkan', 'komentar', 'noindex'];

    public function bolehLihat(User $u, Article $a): bool
    {
        return $u->can('news.artikel.semua') || ($u->can('news.artikel.view') && $a->author_id === $u->id);
    }

    public function bolehSunting(User $u, Article $a): bool
    {
        if (! $u->can('news.artikel.update')) {
            return false;
        }
        if ($u->can('news.artikel.semua')) {
            return true;
        }
        if ($a->author_id !== $u->id) {
            return false;
        }

        // Writers keep editing drafts and articles in review; once published only if they may publish themselves.
        return in_array($a->status, [Article::DRAF, Article::REVIEW], true) || $this->bolehTerbitSendiri($u);
    }

    public function bolehHapus(User $u, Article $a): bool
    {
        if (! $u->can('news.artikel.delete')) {
            return false;
        }

        return $u->can('news.artikel.semua') || ($a->author_id === $u->id && $a->status === Article::DRAF);
    }

    public function bolehTerbit(User $u, ?Article $a = null): bool
    {
        return $u->can('news.artikel.terbit') || ($this->bolehTerbitSendiri($u) && ($a === null || $a->author_id === null || $a->author_id === $u->id));
    }

    public function bolehTerbitSendiri(User $u): bool
    {
        return (bool) setting('berita.redaksi.terbit_sendiri', false) && $u->can('news.artikel.terbit_sendiri');
    }

    /**
     * Save the article with its sections/tags/topics and record a revision.
     *
     * @param  array<string, mixed>  $atribut
     * @param  array{categories?: list<int>, tags?: list<int>, topics?: list<int>}  $relasi
     */
    public function simpan(Article $a, array $atribut, array $relasi, User $u): Article
    {
        return DB::transaction(function () use ($a, $atribut, $relasi, $u) {
            $a->fill($atribut);
            if (trim((string) $a->slug) === '') {
                $a->slug = $this->slug($a->judul, $a->id);
            }
            if (! $a->exists) {
                $a->status = Article::DRAF;
                $a->author_id ??= $u->id;
            }
            $a->dikunci_oleh = $u->id;
            $a->dikunci_at = now();
            $a->save();

            $a->categories()->sync(array_values(array_diff($relasi['categories'] ?? [], [$a->category_id])));
            $a->tags()->sync($relasi['tags'] ?? []);
            $a->topics()->sync($relasi['topics'] ?? []);
            $this->revisi($a, $u);

            return $a;
        });
    }

    /** Unique slug that also avoids slugs other articles used before. */
    public function slug(string $judul, ?int $abaikan = null): string
    {
        $base = mb_substr(Str::slug($judul) ?: 'berita', 0, 200);
        $slug = $base;
        for ($n = 2; $this->slugTerpakai($slug, $abaikan); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    public function slugTerpakai(string $slug, ?int $abaikan = null): bool
    {
        return Article::query()->withTrashed()->where('slug', $slug)->whereKeyNot($abaikan ?? 0)->exists()
            || OldSlug::query()->where('slug', $slug)->where('article_id', '!=', $abaikan ?? 0)->exists();
    }

    public function kirimReview(Article $a, User $u): void
    {
        $this->ubahStatus($a, Article::REVIEW, $u);
        $editor = User::query()->whereHas('roles')->whereKeyNot($u->id)->get()->filter(fn (User $e) => $e->can('news.artikel.terbit'));
        $this->kabari($editor, new ArtikelReview($a->id, $a->judul, (string) $u->name));
    }

    public function kembalikan(Article $a, User $u, string $catatan): void
    {
        $this->ubahStatus($a, Article::DRAF, $u, $catatan, Note::KEMBALI);
        if ($a->author !== null && $a->author_id !== $u->id) {
            $this->kabari(collect([$a->author]), new ArtikelDikembalikan($a->id, $a->judul, $catatan));
        }
    }

    /** Publish now, or schedule when $waktu lies in the future. */
    public function terbitkan(Article $a, User $u, ?Carbon $waktu = null): void
    {
        $a->diterbitkan_at = $waktu ?? ($a->diterbitkan_at !== null && $a->status === Article::TERBIT ? $a->diterbitkan_at : now());
        $a->editor_id = $u->id;
        $this->ubahStatus($a, Article::TERBIT, $u);
        if ($a->author !== null && $a->author_id !== $u->id) {
            $this->kabari(collect([$a->author]), new ArtikelTerbit($a->id, $a->judul, $a->diterbitkan_at->isFuture() ? $a->diterbitkan_at : null));
        }
    }

    /** Take a published article off the site, back to draft. */
    public function tarik(Article $a, User $u): void
    {
        $this->ubahStatus($a, Article::DRAF, $u);
    }

    public function arsipkan(Article $a, User $u): void
    {
        $this->ubahStatus($a, Article::ARSIP, $u);
    }

    public function catat(Article $a, User $u, string $isi, string $jenis = Note::CATATAN): Note
    {
        return $a->notes()->create(['user_id' => $u->id, 'jenis' => $jenis, 'isi' => $isi]);
    }

    /** Put a revision's content back (the restore itself becomes a new revision). */
    public function pulihkan(Article $a, Revision $r, User $u): void
    {
        abort_unless($r->article_id === $a->id, 404);
        $data = $r->data;
        $relasi = ['categories' => $data['categories'] ?? [], 'tags' => $data['tags'] ?? [], 'topics' => $data['topics'] ?? []];
        $atribut = array_intersect_key($data, array_flip(self::SNAPSHOT)) + ['judul' => $r->judul, 'isi' => $r->isi];
        if (isset($atribut['slug']) && $this->slugTerpakai((string) $atribut['slug'], $a->id)) {
            unset($atribut['slug']);
        }
        $this->simpan($a, $atribut, $relasi, $u);
    }

    /** The other user currently editing this article, if any. */
    public function pemegangKunci(Article $a, User $u): ?User
    {
        if ($a->dikunci_oleh === null || $a->dikunci_oleh === $u->id || $a->dikunci_at === null
            || $a->dikunci_at->lt(now()->subMinutes(self::KUNCI_MENIT))) {
            return null;
        }

        return User::query()->find($a->dikunci_oleh);
    }

    public function kunci(Article $a, User $u): void
    {
        Article::query()->whereKey($a->id)->update(['dikunci_oleh' => $u->id, 'dikunci_at' => now()]);
    }

    public function lepas(Article $a, User $u): void
    {
        Article::query()->whereKey($a->id)->where('dikunci_oleh', $u->id)->update(['dikunci_oleh' => null, 'dikunci_at' => null]);
    }

    private function ubahStatus(Article $a, string $status, User $u, ?string $catatan = null, string $jenis = Note::STATUS): void
    {
        DB::transaction(function () use ($a, $status, $u, $catatan, $jenis) {
            $dari = $a->statusTampil();
            $a->status = $status;
            $a->save();
            $label = __('news::news.artikel.catatan_status', ['dari' => __('news::news.artikel.status.'.$dari), 'ke' => $a->statusLabel()]);
            $this->catat($a, $u, $catatan !== null ? $label."\n".$catatan : $label, $jenis);
        });
        Seo::segarkan();
    }

    private function revisi(Article $a, User $u): void
    {
        $data = array_intersect_key($a->getAttributes(), array_flip(self::SNAPSHOT));
        $data['galeri'] = $a->galeri;
        $data['categories'] = $a->categories()->pluck('news_categories.id')->all();
        $data['tags'] = $a->tags()->pluck('news_tags.id')->all();
        $data['topics'] = $a->topics()->pluck('news_topics.id')->all();
        $terakhir = Revision::query()->where('article_id', $a->id)->latest('id')->first();
        if ($terakhir !== null && $terakhir->judul === $a->judul && $terakhir->isi === $a->isi && $terakhir->data == $data) {
            return; // nothing changed (e.g. saved again right before publishing)
        }
        $a->revisions()->create(['user_id' => $u->id, 'judul' => $a->judul, 'isi' => $a->isi, 'data' => $data]);

        $batas = max(1, (int) setting('berita.redaksi.batas_revisi', 30));
        $simpan = Revision::query()->where('article_id', $a->id)->orderByDesc('id')->limit($batas)->pluck('id');
        Revision::query()->where('article_id', $a->id)->whereNotIn('id', $simpan)->delete();
    }

    /** @param  iterable<User>  $users */
    private function kabari(iterable $users, object $notification): void
    {
        $users = collect($users);
        if ($users->isNotEmpty()) {
            rescue(fn () => Notification::send($users, $notification));
        }
    }
}
