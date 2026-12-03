<?php

declare(strict_types=1);

namespace App\Siakad\Edom;

/** One questionnaire of a student: a lecturer of a class in their approved KRS. */
final readonly class Tugas
{
    public function __construct(
        public int $kelas_id,
        public string $kelas,
        public string $mata_kuliah,
        public int $dosen_id,
        public string $dosen,
        public bool $sudah,
    ) {}
}
