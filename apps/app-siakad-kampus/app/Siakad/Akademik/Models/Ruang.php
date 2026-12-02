<?php

declare(strict_types=1);

namespace App\Siakad\Akademik\Models;

use App\Siakad\Support\BlocksDeletion;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $kode
 * @property string $nama
 * @property string|null $gedung
 * @property int $kapasitas
 * @property bool $aktif
 */
class Ruang extends Model implements BlocksDeletion
{
    use Auditable;

    protected $table = 'sia_ruang';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['aktif' => 'boolean', 'kapasitas' => 'integer'];
    }

    public function deletionBlocker(): ?string
    {
        return null; // extended when jadwal arrives
    }
}
