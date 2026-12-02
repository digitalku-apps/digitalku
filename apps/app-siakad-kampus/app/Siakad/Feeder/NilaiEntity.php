<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;

/** Published (locked) grades of the active term: UpdateNilaiPerkuliahanKelas. */
class NilaiEntity extends PesertaKelasEntity
{
    public function key(): string
    {
        return 'nilai';
    }

    public function order(): int
    {
        return 80;
    }

    public function records(): iterable
    {
        foreach ($this->rows(graded: true) as $r) {
            yield new FeederRecord((string) $r->id, $r->nim.' — '.$r->kode.' '.$r->kelas.' · '.$r->nilai_huruf,
                FeederRecord::hash([(float) $r->nilai_angka, $r->nilai_huruf, (float) $r->bobot]), $r);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{kelas_id: int, mahasiswa_id: int, nilai_angka: string|float|null, nilai_huruf: string, bobot: string|float} $r */
        $r = $record->model;
        $context->update('UpdateNilaiPerkuliahanKelas', [
            'id_kelas_kuliah' => $context->ref('kelas', $r->kelas_id, 'id_kelas_kuliah'),
            'id_registrasi_mahasiswa' => $context->ref('mahasiswa', $r->mahasiswa_id, 'id_registrasi_mahasiswa'),
        ], ['nilai_angka' => round((float) $r->nilai_angka, 2), 'nilai_huruf' => $r->nilai_huruf, 'nilai_indeks' => round((float) $r->bobot, 2)]);
        $context->keep('nilai', $r->nilai_huruf);
    }
}
