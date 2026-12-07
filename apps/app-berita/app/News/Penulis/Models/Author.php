<?php

declare(strict_types=1);

namespace App\News\Penulis\Models;

use App\Models\User;
use App\News\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Public author profile of an admin user (spec 40 §6).
 *
 * @property int $id
 * @property int $user_id
 * @property string $nama
 * @property string $slug
 * @property string|null $jabatan
 * @property string|null $foto
 * @property string|null $bio
 * @property array<string, string>|null $sosial
 * @property bool $tampil_redaksi
 * @property int $urutan
 * @property Carbon|null $updated_at
 */
class Author extends Model
{
    use Auditable;

    public const DISK = 'public';

    /** Social links shown on the author page. */
    public const SOSIAL = ['website', 'x', 'facebook', 'instagram', 'linkedin'];

    protected $table = 'news_authors';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sosial' => 'array', 'tampil_redaksi' => 'boolean', 'urutan' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fotoUrl(): ?string
    {
        return Media::url($this->foto, self::DISK);
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $a) => Media::delete($a->foto, self::DISK));
    }
}
