<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan\Models;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Core\Access\Scopes\HasDataScope;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A bill for one student (spec 20 §10).
 *
 * @property int $id
 * @property string|null $nomor
 * @property int $mahasiswa_id
 * @property int $prodi_id
 * @property int|null $user_id
 * @property int|null $semester_id
 * @property string $jenis
 * @property string|null $keterangan
 * @property string $subtotal
 * @property string $potongan
 * @property string $total
 * @property string $dibayar
 * @property Carbon|null $jatuh_tempo
 * @property string $status
 * @property string|null $alasan_batal
 * @property int|null $dibuat_oleh
 * @property-read Mahasiswa|null $mahasiswa
 * @property-read Semester|null $semester
 * @property-read Collection<int, TagihanItem> $items
 * @property-read Collection<int, Pembayaran> $pembayaran
 */
class Tagihan extends Model
{
    use Auditable, HasDataScope;

    public const BELUM = 'belum';

    public const SEBAGIAN = 'sebagian';

    public const LUNAS = 'lunas';

    public const BATAL = 'batal';

    public const STATUS = [self::BELUM, self::SEBAGIAN, self::LUNAS, self::BATAL];

    protected $table = 'sia_tagihan';

    protected $guarded = ['id'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::BELUM, 'potongan' => 0, 'dibayar' => 0];

    protected function casts(): array
    {
        return ['jatuh_tempo' => 'date'];
    }

    /** @return array<string, string> */
    public function dataScopeColumns(): array
    {
        return ['prodi' => 'prodi_id', 'self' => 'user_id'];
    }

    protected static function booted(): void
    {
        static::created(function (Tagihan $t) {
            if ($t->nomor === null) {
                $t->forceFill(['nomor' => sprintf('TG%s%06d', now()->format('Y'), $t->id)])->saveQuietly();
            }
        });
    }

    /** @return BelongsTo<Mahasiswa, $this> */
    public function mahasiswa(): BelongsTo
    {
        return $this->belongsTo(Mahasiswa::class)->withoutGlobalScopes();
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return HasMany<TagihanItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(TagihanItem::class);
    }

    /** @return HasMany<Pembayaran, $this> */
    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class)->withoutGlobalScopes();
    }

    public function sisa(): float
    {
        return max(0.0, round((float) $this->total - (float) $this->dibayar, 2));
    }

    /** Open for payment: not paid off and not cancelled. */
    public function terbuka(): bool
    {
        return in_array($this->status, [self::BELUM, self::SEBAGIAN], true);
    }

    /** Recompute paid amount and status from accepted payments. */
    public function hitungUlang(): void
    {
        if ($this->status === self::BATAL) {
            return;
        }
        $dibayar = round((float) $this->pembayaran()->where('status', Pembayaran::DITERIMA)->sum('jumlah'), 2);
        $status = match (true) {
            $dibayar + 0.004 >= (float) $this->total => self::LUNAS,
            $dibayar > 0 => self::SEBAGIAN,
            default => self::BELUM,
        };
        $this->forceFill(['dibayar' => $dibayar, 'status' => $status])->save();
    }
}
