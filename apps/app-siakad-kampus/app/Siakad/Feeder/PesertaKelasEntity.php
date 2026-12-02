<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Krs\Models\Krs;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Illuminate\Support\Facades\DB;

/** Class participants = approved KRS rows of the active term: InsertPesertaKelasKuliah. */
class PesertaKelasEntity extends Entity
{
    public function key(): string
    {
        return 'peserta_kelas';
    }

    public function order(): int
    {
        return 70;
    }

    public function records(): iterable
    {
        foreach ($this->rows() as $r) {
            yield new FeederRecord((string) $r->id, $r->nim.' — '.$r->kode.' '.$r->kelas, FeederRecord::hash([(int) $r->kelas_id, (int) $r->mahasiswa_id]), $r);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{kelas_id: int, mahasiswa_id: int} $r */
        $r = $record->model;
        $context->insert('InsertPesertaKelasKuliah', [
            'id_kelas_kuliah' => $context->ref('kelas', $r->kelas_id, 'id_kelas_kuliah'),
            'id_registrasi_mahasiswa' => $context->ref('mahasiswa', $r->mahasiswa_id, 'id_registrasi_mahasiswa'),
        ]);
        $context->keep('peserta', '1');
    }

    /** @return iterable<object> */
    protected function rows(bool $graded = false): iterable
    {
        $semester = $this->semester();
        if ($semester === null) {
            return [];
        }

        return DB::table('sia_krs_detail as d')->join('sia_krs as k', 'k.id', '=', 'd.krs_id')->join('sia_kelas as c', 'c.id', '=', 'd.kelas_id')
            ->join('sia_mahasiswa as m', 'm.id', '=', 'k.mahasiswa_id')->join('sia_mata_kuliah as mk', 'mk.id', '=', 'd.mata_kuliah_id')
            ->where('k.semester_id', $semester->id)->where('k.status', Krs::DISETUJUI)
            ->when($graded, fn ($q) => $q->whereNotNull('c.nilai_dikunci_at')->whereNotNull('d.nilai_huruf'))
            ->orderBy('d.id')
            ->get(['d.id', 'd.kelas_id', 'k.mahasiswa_id', 'm.nim', 'mk.kode', 'c.nama as kelas', 'd.nilai_angka', 'd.nilai_huruf', 'd.bobot']);
    }
}
