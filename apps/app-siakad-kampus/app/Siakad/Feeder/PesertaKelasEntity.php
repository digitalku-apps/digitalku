<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use Digitalku\Modules\Feeder\Contracts\RemovableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\Models\MapRecord;

/** Class participants = approved KRS rows of the chosen term: Insert/DeletePesertaKelasKuliah. */
class PesertaKelasEntity extends Entity implements RemovableEntity
{
    public function key(): string
    {
        return 'peserta_kelas';
    }

    public function order(): int
    {
        return 70;
    }

    public function records(array $options): iterable
    {
        foreach ($this->krsRows($options) as $r) {
            yield new FeederRecord((string) $r->id, $r->nim.' — '.$r->kode.' '.$r->kelas, FeederRecord::hash([(int) $r->kelas_id, (int) $r->mahasiswa_id]), $r);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{kelas_id: int, mahasiswa_id: int} $r */
        $r = $record->model;
        $key = [
            'id_kelas_kuliah' => $context->ref('kelas', $r->kelas_id, 'id_kelas_kuliah'),
            'id_registrasi_mahasiswa' => $context->ref('mahasiswa', $r->mahasiswa_id, 'id_registrasi_mahasiswa'),
        ];
        $context->insert('InsertPesertaKelasKuliah', $key);
        foreach ($key as $field => $value) {
            $context->keep($field, $value);
        }
    }

    /** A dropped KRS row (or a KRS no longer approved) leaves the class in Feeder too. */
    public function remove(MapRecord $map, FeederContext $context): void
    {
        $context->delete('DeletePesertaKelasKuliah', ['id_kelas_kuliah' => (string) $context->id('id_kelas_kuliah'), 'id_registrasi_mahasiswa' => (string) $context->id('id_registrasi_mahasiswa')]);
    }
}
