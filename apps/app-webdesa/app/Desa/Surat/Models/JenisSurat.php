<?php

declare(strict_types=1);

namespace App\Desa\Surat\Models;

use App\Desa\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Letter type: template with placeholders, extra fields asked from the resident, requirements (spec 50 §10).
 *
 * @property int $id
 * @property string $nama
 * @property string $kode
 * @property string $slug
 * @property string|null $templat
 * @property array<int, mixed>|null $isian
 * @property string|null $syarat
 * @property bool $online
 * @property bool $perlu_ttd
 * @property bool $aktif
 * @property int $urutan
 */
class JenisSurat extends Model implements BlocksDeletion
{
    use Auditable;

    public const TIPE_ISIAN = ['text', 'textarea', 'date', 'number'];

    protected $table = 'desa_surat_jenis';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['isian' => 'array', 'online' => 'boolean', 'perlu_ttd' => 'boolean', 'aktif' => 'boolean', 'urutan' => 'integer'];
    }

    /** @return HasMany<Surat, $this> */
    public function surat(): HasMany
    {
        return $this->hasMany(Surat::class, 'jenis_id');
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true);
    }

    /** @param  Builder<self>  $query */
    public function scopeOnline(Builder $query): void
    {
        $query->where('aktif', true)->where('online', true);
    }

    /** @return list<array{kunci: string, label: string, tipe: string, wajib: bool}> */
    public function daftarIsian(): array
    {
        $out = [];
        foreach ($this->isian ?? [] as $i) {
            if (is_array($i) && is_string($i['kunci'] ?? null) && $i['kunci'] !== '') {
                $out[] = ['kunci' => $i['kunci'], 'label' => (string) ($i['label'] ?? $i['kunci']),
                    'tipe' => in_array($i['tipe'] ?? null, self::TIPE_ISIAN, true) ? (string) $i['tipe'] : 'text', 'wajib' => (bool) ($i['wajib'] ?? false)];
            }
        }

        return $out;
    }

    /** @return list<string> */
    public function daftarSyarat(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->syarat) ?: [])));
    }

    /**
     * Validation rules for the extra fields, keyed "isian.{kunci}".
     *
     * @return array<string, list<string>>
     */
    public function aturanIsian(): array
    {
        $rules = [];
        foreach ($this->daftarIsian() as $i) {
            $rules['isian.'.$i['kunci']] = [$i['wajib'] ? 'required' : 'nullable', ...match ($i['tipe']) {
                'date' => ['date'], 'number' => ['numeric'], 'textarea' => ['string', 'max:2000'], default => ['string', 'max:255'],
            }];
        }

        return $rules;
    }

    /** @return array<string, string> "isian.{kunci}" → label, for validation messages */
    public function labelIsian(): array
    {
        return collect($this->daftarIsian())->mapWithKeys(fn ($i) => ['isian.'.$i['kunci'] => $i['label']])->all();
    }

    /** @return array<int, string> */
    public static function options(): array
    {
        return self::query()->orderBy('urutan')->orderBy('nama')->pluck('nama', 'id')->all();
    }

    public function deletionBlocker(): ?string
    {
        return $this->surat()->exists() ? __('desa::desa.surat-jenis.punya_surat') : null;
    }
}
