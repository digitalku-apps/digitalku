<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\MataKuliah;
use Digitalku\Modules\Feeder\Contracts\CheckableEntity;
use Digitalku\Modules\Feeder\Contracts\RemovableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\Models\MapRecord;

/** Courses: InsertMataKuliah / UpdateMataKuliah (id_matkul). */
class MataKuliahEntity extends Entity implements CheckableEntity, RemovableEntity
{
    /** Local type → Feeder id_jenis_mata_kuliah (A wajib, B pilihan, C wajib peminatan, D pilihan peminatan, S tugas akhir). */
    private const JENIS = ['wajib' => 'A', 'pilihan' => 'B', 'wajib_peminatan' => 'C', 'pilihan_peminatan' => 'D', 'tugas_akhir' => 'S'];

    public function key(): string
    {
        return 'matakuliah';
    }

    public function order(): int
    {
        return 20;
    }

    public function records(array $options): iterable
    {
        foreach (MataKuliah::withoutDataScope()->orderBy('prodi_id')->orderBy('kode')->get() as $mk) {
            yield new FeederRecord((string) $mk->id, $mk->kode.' '.$mk->label('id'), FeederRecord::hash($this->data($mk, '')), $mk);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var MataKuliah $mk */
        $mk = $record->model;
        $data = $this->data($mk, $context->ref('prodi', $mk->prodi_id, 'id_prodi'));
        $this->required(['kode' => $data['kode_mata_kuliah'], 'nama' => $data['nama_mata_kuliah'], 'sks' => $data['sks_mata_kuliah'] ?: null]);

        if (($id = $context->id('id_matkul')) !== null) {
            $context->update('UpdateMataKuliah', ['id_matkul' => $id], $data);

            return;
        }
        $context->keep('id_matkul', $this->idFrom($context->insert('InsertMataKuliah', $data), 'id_matkul', $context));
    }

    /** @return array<string, mixed> */
    private function data(MataKuliah $mk, string $idProdi): array
    {
        return [
            'kode_mata_kuliah' => $mk->kode, 'nama_mata_kuliah' => $mk->getTranslation('nama', 'id'), 'id_prodi' => $idProdi,
            'id_jenis_mata_kuliah' => self::JENIS[$mk->jenis] ?? 'A',
            'sks_mata_kuliah' => (int) $mk->sks, 'sks_tatap_muka' => (int) $mk->sks_tatap_muka, 'sks_praktek' => (int) $mk->sks_praktikum,
            'sks_praktek_lapangan' => (int) $mk->sks_lapangan, 'sks_simulasi' => (int) $mk->sks_simulasi,
        ];
    }

    /** Courses are not term-bound: one global scope. */
    public function scope(array $options): string
    {
        return '*';
    }

    public function remove(MapRecord $map, FeederContext $context): void
    {
        $context->delete('DeleteMataKuliah', ['id_matkul' => (string) $context->id('id_matkul')]);
    }

    public function check(FeederRecord $record, FeederContext $context): array
    {
        /** @var MataKuliah $mk */
        $mk = $record->model;
        $local = array_diff_key($this->data($mk, ''), ['id_prodi' => true]);
        $row = $context->get('GetDetailMataKuliah', "id_matkul='".self::quote((string) $context->id('id_matkul'))."'")[0] ?? null;

        return $this->differences($local, $row);
    }
}
