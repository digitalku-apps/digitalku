<?php

declare(strict_types=1);

namespace App\News\Artikel\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Internal newsroom note on an article; never shown on the site (spec 40 §5).
 *
 * @property int $id
 * @property int $article_id
 * @property int|null $user_id
 * @property string $jenis catatan | kembali | status
 * @property string $isi
 * @property Carbon|null $created_at
 */
class Note extends Model
{
    public const UPDATED_AT = null;

    public const CATATAN = 'catatan';

    public const KEMBALI = 'kembali';

    public const STATUS = 'status';

    protected $table = 'news_article_notes';

    protected $guarded = ['id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
