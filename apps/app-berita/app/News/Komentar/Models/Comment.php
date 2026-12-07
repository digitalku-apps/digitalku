<?php

declare(strict_types=1);

namespace App\News\Komentar\Models;

use App\Models\User;
use App\News\Artikel\Models\Article;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $article_id
 * @property int|null $parent_id
 * @property int|null $user_id
 * @property string $nama
 * @property string $email
 * @property string $isi
 * @property string $status
 * @property string|null $ip
 * @property string|null $user_agent
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Article|null $article
 * @property-read Comment|null $parent
 */
class Comment extends Model
{
    use Prunable;

    public const MENUNGGU = 'menunggu';

    public const TERBIT = 'terbit';

    public const SPAM = 'spam';

    public const STATUS = [self::MENUNGGU, self::TERBIT, self::SPAM];

    public const WARNA = [self::MENUNGGU => 'warning', self::TERBIT => 'success', self::SPAM => 'danger'];

    /** Spam (with its email and IP) is removed after this many days (spec 40 §7). */
    public const SIMPAN_SPAM_HARI = 30;

    protected $table = 'news_comments';

    protected $fillable = ['article_id', 'parent_id', 'user_id', 'nama', 'email', 'isi', 'status', 'ip', 'user_agent'];

    /** @return BelongsTo<Article, $this> */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** @return BelongsTo<Comment, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<Comment, $this> */
    public function balasan(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @param  Builder<Comment>  $query */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('status', self::TERBIT);
    }

    /** @return Builder<Comment> */
    public function prunable(): Builder
    {
        return Comment::query()->where('status', self::SPAM)->where('updated_at', '<', now()->subDays(self::SIMPAN_SPAM_HARI));
    }
}
