<?php

declare(strict_types=1);

namespace App\Siakad\Situs\Models;

use Digitalku\Core\Audit\Auditable;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Spatie\Translatable\HasTranslations;

/**
 * Static page of the public website (profile, vision & mission, …), shown at
 * /halaman/{slug}. Title and content per language; content is rich text that
 * the form sanitizes.
 *
 * @property int $id
 * @property string $slug
 * @property bool $tampil_di_menu
 * @property int $urutan
 * @property bool $terbit
 * @property string|null $gambar
 * @property Carbon|null $updated_at
 */
class Halaman extends Model
{
    use Auditable, HasTranslations;

    public const DISK = 'public';

    /** Slugs used by other frontend pages. */
    public const RESERVED = ['kontak', 'pengumuman', 'admin'];

    protected $table = 'sia_halaman';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['judul', 'isi'];

    protected function casts(): array
    {
        return ['tampil_di_menu' => 'boolean', 'terbit' => 'boolean', 'urutan' => 'integer'];
    }

    protected static function booted(): void
    {
        static::deleted(function (self $h) {
            if ($h->gambar !== null && $h->gambar !== '' && ! MediaPicker::isUrl($h->gambar)) {
                Storage::disk(self::DISK)->delete($h->gambar);
            }
        });
    }

    /** @param  Builder<self>  $query */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('terbit', true);
    }

    public function gambarUrl(): ?string
    {
        if ($this->gambar === null || $this->gambar === '') {
            return null;
        }

        return MediaPicker::isUrl($this->gambar) ? $this->gambar : Storage::disk(self::DISK)->url($this->gambar);
    }
}
