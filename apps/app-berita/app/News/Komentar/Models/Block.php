<?php

declare(strict_types=1);

namespace App\News\Komentar\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $jenis
 * @property string $nilai
 * @property int|null $created_by
 * @property Carbon|null $created_at
 */
class Block extends Model
{
    public const EMAIL = 'email';

    public const IP = 'ip';

    protected $table = 'news_comment_blocks';

    protected $fillable = ['jenis', 'nilai', 'created_by'];

    public static function terblokir(?string $email, ?string $ip): bool
    {
        return static::query()->where(fn ($q) => $q
            ->where(fn ($q) => $q->where('jenis', self::EMAIL)->where('nilai', mb_strtolower((string) $email)))
            ->orWhere(fn ($q) => $q->where('jenis', self::IP)->where('nilai', (string) $ip)))->exists();
    }
}
