<?php

declare(strict_types=1);

namespace App\News\Artikel\Models;

use App\Models\User;
use App\News\Support\Media;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Tag;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * News article (spec 40 §4). "Scheduled" is not a stored status: a published
 * article whose diterbitkan_at is still in the future.
 *
 * @property int $id
 * @property string $tipe
 * @property string $judul
 * @property string $slug
 * @property string|null $judul_seo
 * @property string|null $ringkasan
 * @property string|null $isi
 * @property string|null $gambar
 * @property string|null $gambar_keterangan
 * @property string|null $gambar_kredit
 * @property list<array{url: string, keterangan?: string|null}>|null $galeri
 * @property string|null $video_url
 * @property string|null $dateline
 * @property string|null $sumber
 * @property string|null $sumber_url
 * @property int|null $category_id
 * @property int|null $author_id
 * @property string|null $byline_tamu
 * @property int|null $editor_id
 * @property string $status
 * @property Carbon|null $diterbitkan_at
 * @property bool $headline
 * @property bool $breaking
 * @property bool $pilihan
 * @property bool $disematkan
 * @property bool $komentar
 * @property bool $noindex
 * @property int $jumlah_baca
 * @property int|null $dikunci_oleh
 * @property Carbon|null $dikunci_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Article extends Model
{
    use Auditable, SoftDeletes;

    public const DISK = 'public';

    public const STANDAR = 'standar';

    public const FOTO = 'foto';

    public const VIDEO = 'video';

    public const TIPE = [self::STANDAR, self::FOTO, self::VIDEO];

    public const DRAF = 'draf';

    public const REVIEW = 'review';

    public const TERBIT = 'terbit';

    public const ARSIP = 'arsip';

    /** Status shown in lists; "terjadwal" is derived from TERBIT + a future date. */
    public const TERJADWAL = 'terjadwal';

    public const WARNA = [self::DRAF => 'gray', self::REVIEW => 'warning', self::TERJADWAL => 'info', self::TERBIT => 'success', self::ARSIP => 'danger'];

    protected $table = 'news_articles';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'galeri' => 'array', 'diterbitkan_at' => 'datetime', 'dikunci_at' => 'datetime',
            'headline' => 'boolean', 'breaking' => 'boolean', 'pilihan' => 'boolean', 'disematkan' => 'boolean',
            'komentar' => 'boolean', 'noindex' => 'boolean', 'jumlah_baca' => 'integer',
        ];
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'news_article_category');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'news_article_tag');
    }

    /** @return BelongsToMany<Topic, $this> */
    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'news_article_topic');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    /** @return HasMany<Revision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class)->latest('id');
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class)->latest('id');
    }

    /** @return HasMany<OldSlug, $this> */
    public function oldSlugs(): HasMany
    {
        return $this->hasMany(OldSlug::class);
    }

    /**
     * Live on the site: published and the publication time has come.
     *
     * @param  Builder<self>  $query
     */
    public function scopeTayang(Builder $query): void
    {
        $query->where('status', self::TERBIT)->where('diterbitkan_at', '<=', now());
    }

    /** draf | review | terjadwal | terbit | arsip */
    public function statusTampil(): string
    {
        return $this->status === self::TERBIT && $this->diterbitkan_at?->isFuture() ? self::TERJADWAL : $this->status;
    }

    public function statusLabel(): string
    {
        return __('news::news.artikel.status.'.$this->statusTampil());
    }

    public function tayang(): bool
    {
        return $this->statusTampil() === self::TERBIT;
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK);
    }

    /** Byline: guest byline, else the author's public profile name, else the account name. */
    public function byline(): ?string
    {
        if ($this->byline_tamu !== null && $this->byline_tamu !== '') {
            return $this->byline_tamu;
        }

        return $this->author?->newsAuthor->nama ?? $this->author?->name;
    }

    protected static function booted(): void
    {
        // Remember the previous slug so old links keep working (301, spec 40 §4).
        static::updating(function (self $a) {
            $old = $a->getOriginal('slug');
            if ($a->isDirty('slug') && is_string($old) && $old !== '') {
                OldSlug::query()->firstOrCreate(['slug' => $old], ['article_id' => $a->id]);
                OldSlug::query()->where('slug', $a->slug)->delete();
            }
        });
        static::forceDeleted(function (self $a) {
            Media::delete($a->gambar, self::DISK);
            // Gallery items are media-library URLs (kept) or files stored on our disk (removed with the article).
            foreach ($a->galeri ?? [] as $g) {
                Media::delete($g['url'], self::DISK);
            }
        });
    }
}
