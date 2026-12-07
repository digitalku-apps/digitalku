<?php

declare(strict_types=1);

namespace App\News\Artikel\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Snapshot of an article taken on every save (spec 40 §4).
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $user_id
 * @property string $judul
 * @property string|null $isi
 * @property array<string, mixed> $data
 * @property Carbon|null $created_at
 */
class Revision extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'news_article_revisions';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
