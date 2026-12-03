<?php

declare(strict_types=1);

namespace App\Siakad\Edom\Models;

use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Translatable\HasTranslations;

/**
 * EDOM question, answered on a 1–5 scale.
 *
 * @property int $id
 * @property string|null $kelompok
 * @property int $urutan
 * @property bool $aktif
 */
class Pertanyaan extends Model
{
    use Auditable, HasTranslations;

    protected $table = 'sia_edom_pertanyaan';

    protected $guarded = ['id'];

    /** @var list<string> */
    public array $translatable = ['teks'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'urutan' => 'integer'];
    }

    /** @param  Builder<self>  $query */
    public function scopeAktif(Builder $query): void
    {
        $query->where('aktif', true)->orderBy('urutan')->orderBy('id');
    }
}
