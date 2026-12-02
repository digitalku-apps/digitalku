<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Perkuliahan\Models\Kelas;
use Digitalku\Modules\Feeder\Contracts\CheckableEntity;
use Digitalku\Modules\Feeder\Contracts\RemovableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\Models\MapRecord;

/** Classes of the chosen term: Insert/Update/DeleteKelasKuliah (id_kelas_kuliah). */
class KelasEntity extends Entity implements CheckableEntity, RemovableEntity
{
    public function key(): string
    {
        return 'kelas';
    }

    public function order(): int
    {
        return 50;
    }

    public function records(array $options): iterable
    {
        $semester = $this->semester($options);
        if ($semester === null) {
            return;
        }
        foreach (Kelas::withoutDataScope()->with(['mataKuliah', 'semester'])->where('semester_id', $semester->id)->orderBy('id')->get() as $k) {
            yield new FeederRecord((string) $k->id, $k->label('id'), FeederRecord::hash([$k->nama, $k->mata_kuliah_id, $k->prodi_id, $semester->kode]), $k);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var Kelas $k */
        $k = $record->model;
        $data = [
            'id_prodi' => $context->ref('prodi', $k->prodi_id, 'id_prodi'), 'id_semester' => (string) $k->semester?->kode,
            'id_matkul' => $context->ref('matakuliah', $k->mata_kuliah_id, 'id_matkul'), 'nama_kelas_kuliah' => mb_substr($k->nama, 0, 5),
        ];
        if (($id = $context->id('id_kelas_kuliah')) !== null) {
            $context->update('UpdateKelasKuliah', ['id_kelas_kuliah' => $id], $data);

            return;
        }
        $context->keep('id_kelas_kuliah', $this->idFrom($context->insert('InsertKelasKuliah', $data), 'id_kelas_kuliah', $context));
    }

    public function remove(MapRecord $map, FeederContext $context): void
    {
        $context->delete('DeleteKelasKuliah', ['id_kelas_kuliah' => (string) $context->id('id_kelas_kuliah')]);
    }

    public function check(FeederRecord $record, FeederContext $context): array
    {
        /** @var Kelas $k */
        $k = $record->model;
        $local = ['nama_kelas_kuliah' => mb_substr($k->nama, 0, 5), 'id_semester' => (string) $k->semester?->kode,
            'id_matkul' => $context->ref('matakuliah', $k->mata_kuliah_id, 'id_matkul')];
        $row = $context->get('GetDetailKelasKuliah', "id_kelas_kuliah='".self::quote((string) $context->id('id_kelas_kuliah'))."'")[0] ?? null;

        return $this->differences($local, $row);
    }
}
