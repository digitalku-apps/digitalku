<?php

declare(strict_types=1);

namespace App\News\Taksonomi\Models;

use App\News\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Topic / special coverage with its own page and cover image (spec 40 §6).
 *
 * @property int $id
 * @property string $judul
 * @property string $slug
 * @property string|null $deskripsi
 * @property string|null $gambar
 * @property int $urutan
 * @property bool $aktif
 * @property Carbon|null $updated_at
 */
class Topic extends Model
{
    use Auditable;

    public const DISK = 'public';

    protected $table = 'news_topics';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK);
    }

    protected static function booted(): void
    {
        static::deleted(fn (self $t) => Media::delete($t->gambar, self::DISK));
    }
}
