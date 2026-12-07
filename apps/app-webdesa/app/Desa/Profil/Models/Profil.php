<?php

declare(strict_types=1);

namespace App\Desa\Profil\Models;

use App\Desa\Support\Media;
use Digitalku\Core\Audit\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * The village profile texts and geography (spec 50 §4); a single row.
 *
 * @property int $id
 * @property string|null $sejarah
 * @property string|null $visi
 * @property string|null $misi
 * @property string|null $sambutan
 * @property float|null $luas_wilayah
 * @property string|null $batas_utara
 * @property string|null $batas_selatan
 * @property string|null $batas_timur
 * @property string|null $batas_barat
 * @property string|null $peta_url
 * @property string|null $foto_kantor
 * @property string|null $stempel
 */
class Profil extends Model
{
    use Auditable;

    public const DISK = 'public';

    /** The stamp image stays off the public disk. */
    public const DISK_PRIVAT = 'local';

    protected $table = 'desa_profil';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['luas_wilayah' => 'float'];
    }

    public static function data(): self
    {
        return self::query()->orderBy('id')->first() ?? new self;
    }

    public function fotoKantorUrl(): ?string
    {
        return Media::url($this->foto_kantor, self::DISK);
    }

    /** Only map embeds from known providers are shown in an iframe. */
    public static function petaAman(?string $url): bool
    {
        if ($url === null || $url === '') {
            return false;
        }
        $parts = parse_url($url);

        return ($parts['scheme'] ?? '') === 'https' && in_array($parts['host'] ?? '', ['www.google.com', 'maps.google.com', 'www.openstreetmap.org'], true)
            && (str_starts_with($parts['path'] ?? '', '/maps/embed') || str_starts_with($parts['path'] ?? '', '/export/embed.html'));
    }
}
