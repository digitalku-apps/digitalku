<?php

declare(strict_types=1);

namespace App\Siakad\Edom;

/** Results of one class–lecturer pair; averages only when there are enough respondents. */
final readonly class Hasil
{
    /**
     * @param  array<int, float>  $per_pertanyaan  question id → average
     * @param  list<string>  $saran
     */
    public function __construct(
        public int $kelas_id,
        public string $kelas,
        public string $mata_kuliah,
        public int $prodi_id,
        public int $dosen_id,
        public string $dosen,
        public int $responden,
        public int $peserta,
        public bool $cukup,
        public ?float $rata,
        public array $per_pertanyaan,
        public array $saran,
    ) {}
}
