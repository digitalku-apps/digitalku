<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Models;

use App\Shop\Support\Rupiah;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

/**
 * Product (spec 30 §4). A simple or digital product has exactly one variant;
 * a variable product has one variant per attribute combination.
 *
 * @property int $id
 * @property string $tipe
 * @property string $slug
 * @property int|null $brand_id
 * @property string $status
 * @property bool $unggulan
 * @property string|null $gambar
 * @property array<int, mixed>|null $galeri
 * @property string|null $file_digital
 * @property string|null $url_digital
 * @property int|null $batas_unduh
 * @property int|null $masa_unduh_hari
 */
class Product extends Model
{
    use Auditable, HasTranslations, SoftDeletes;

    public const SEDERHANA = 'sederhana';

    public const BERVARIASI = 'bervariasi';

    public const DIGITAL = 'digital';

    public const TIPE = [self::SEDERHANA, self::BERVARIASI, self::DIGITAL];

    public const STATUS = ['draf', 'terbit', 'arsip'];

    public const DISK = 'public';

    /** Private files of digital products (never public URLs). */
    public const DIGITAL_DISK = 'local';

    protected $table = 'shop_products';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['nama', 'ringkasan', 'deskripsi'];

    protected function casts(): array
    {
        return ['unggulan' => 'boolean', 'galeri' => 'array', 'batas_unduh' => 'integer', 'masa_unduh_hari' => 'integer'];
    }

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsToMany<Category, $this> */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'shop_category_product');
    }

    /**
     * Variant axes of a variable product, in order.
     *
     * @return BelongsToMany<Attribute, $this>
     */
    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'shop_product_attributes')->withPivot('urutan')->orderByPivot('urutan');
    }

    /** @return HasMany<Variant, $this> */
    public function variants(): HasMany
    {
        return $this->hasMany(Variant::class)->orderBy('urutan')->orderBy('id');
    }

    /** @param  Builder<self>  $query */
    public function scopeTerbit(Builder $query): void
    {
        $query->where('status', 'terbit');
    }

    /**
     * Case-insensitive search in the name (all languages). The name is a JSON column, which
     * MySQL compares as binary and PostgreSQL cannot LIKE directly, so it is cast to text first.
     *
     * @param  Builder<self>  $query
     */
    public function scopeNamaMirip(Builder $query, string $term): void
    {
        $pattern = '%'.addcslashes(mb_strtolower($term), '%_\\').'%';
        $column = $query->getQuery()->getGrammar()->wrap($query->qualifyColumn('nama'));
        $sql = match ($query->getConnection()->getDriverName()) {
            'pgsql' => "LOWER({$column}::text) LIKE ?",
            'mysql', 'mariadb' => "LOWER(CAST({$column} AS CHAR)) LIKE ?",
            default => "LOWER({$column}) LIKE ?",
        };
        $query->whereRaw($sql, [$pattern]);
    }

    public function isVariable(): bool
    {
        return $this->tipe === self::BERVARIASI;
    }

    public function isDigital(): bool
    {
        return $this->tipe === self::DIGITAL;
    }

    public function nama(): string
    {
        return (string) $this->getTranslation('nama', app()->getLocale());
    }

    public function gambarUrl(): ?string
    {
        return Media::url($this->gambar, self::DISK);
    }

    /** @return list<string> */
    public function galeriUrls(): array
    {
        return array_values(array_filter(array_map(fn ($g) => Media::url(is_string($g) ? $g : null, self::DISK), $this->galeri ?? [])));
    }

    /** "Rp 50.000" or "Rp 50.000 – Rp 75.000" over active variants. */
    public function hargaLabel(): string
    {
        $prices = $this->variants->where('aktif', true)->pluck('harga');
        if ($prices->isEmpty()) {
            return '–';
        }
        $min = (int) $prices->min();
        $max = (int) $prices->max();

        return $min === $max ? Rupiah::format($min) : Rupiah::format($min).' – '.Rupiah::format($max);
    }

    /** Total stock of managed, active variants (null when none is managed). */
    public function stokTotal(): ?int
    {
        $managed = $this->variants->where('aktif', true)->where('kelola_stok', true);

        return $managed->isEmpty() ? null : (int) $managed->sum('stok');
    }

    protected static function booted(): void
    {
        static::forceDeleted(function (self $p) {
            Media::delete($p->gambar, self::DISK);
            foreach ($p->galeri ?? [] as $g) {
                Media::delete(is_string($g) ? $g : null, self::DISK);
            }
            Media::delete($p->file_digital, self::DIGITAL_DISK);
        });
    }
}
