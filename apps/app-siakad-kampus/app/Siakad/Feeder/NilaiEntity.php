<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use Digitalku\Modules\Feeder\Contracts\CheckableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;

/** Published (locked) grades of the chosen term: UpdateNilaiPerkuliahanKelas. */
class NilaiEntity extends Entity implements CheckableEntity
{
    public function key(): string
    {
        return 'nilai';
    }

    public function order(): int
    {
        return 80;
    }

    public function records(array $options): iterable
    {
        foreach ($this->krsRows($options, graded: true) as $r) {
            yield new FeederRecord((string) $r->id, $r->nim.' — '.$r->kode.' '.$r->kelas.' · '.$r->nilai_huruf,
                FeederRecord::hash([(float) $r->nilai_angka, $r->nilai_huruf, (float) $r->bobot]), $r);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{kelas_id: int, mahasiswa_id: int, nilai_angka: string|float|null, nilai_huruf: string, bobot: string|float} $r */
        $r = $record->model;
        $key = [
            'id_kelas_kuliah' => $context->ref('kelas', $r->kelas_id, 'id_kelas_kuliah'),
            'id_registrasi_mahasiswa' => $context->ref('mahasiswa', $r->mahasiswa_id, 'id_registrasi_mahasiswa'),
        ];
        $context->update('UpdateNilaiPerkuliahanKelas', $key, self::grade($r));
        foreach ($key as $field => $value) {
            $context->keep($field, $value);
        }
    }

    public function check(FeederRecord $record, FeederContext $context): array
    {
        /** @var object{nilai_angka: string|float|null, nilai_huruf: string, bobot: string|float} $r */
        $r = $record->model;
        $filter = "id_kelas_kuliah='".self::quote((string) $context->id('id_kelas_kuliah'))."' and id_registrasi_mahasiswa='".self::quote((string) $context->id('id_registrasi_mahasiswa'))."'";

        return $this->differences(self::grade($r), $context->get('GetDetailNilaiPerkuliahanKelas', $filter)[0] ?? null);
    }

    /**
     * @param  object{nilai_angka: string|float|null, nilai_huruf: string, bobot: string|float}  $r
     * @return array{nilai_angka: float, nilai_huruf: string, nilai_indeks: float}
     */
    private static function grade(object $r): array
    {
        return ['nilai_angka' => round((float) $r->nilai_angka, 2), 'nilai_huruf' => $r->nilai_huruf, 'nilai_indeks' => round((float) $r->bobot, 2)];
    }
}
