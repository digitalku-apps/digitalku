<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Presensi\Models\Pertemuan;
use Digitalku\Modules\Feeder\Contracts\RemovableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\MappingException;
use Digitalku\Modules\Feeder\Models\MapRecord;
use Illuminate\Support\Facades\DB;

/**
 * Teaching lecturers of the chosen term's classes: the lecturer's assignment of the
 * academic year (GetListPenugasanDosen → id_registrasi_dosen), then
 * InsertDosenPengajarKelasKuliah (→ id_aktivitas_mengajar).
 */
class DosenPengajarEntity extends Entity implements RemovableEntity
{
    public function key(): string
    {
        return 'dosen_pengajar';
    }

    public function order(): int
    {
        return 60;
    }

    public function records(array $options): iterable
    {
        $semester = $this->semester($options);
        if ($semester === null) {
            return;
        }
        $rows = DB::table('sia_kelas_dosen as kd')->join('sia_kelas as k', 'k.id', '=', 'kd.kelas_id')->join('sia_dosen as d', 'd.id', '=', 'kd.dosen_id')
            ->join('sia_mata_kuliah as mk', 'mk.id', '=', 'k.mata_kuliah_id')
            ->where('k.semester_id', $semester->id)->orderBy('kd.id')
            ->get(['kd.id', 'kd.kelas_id', 'kd.dosen_id', 'kd.rencana_pertemuan', 'k.nama as kelas', 'mk.kode', 'mk.sks', 'd.nama', 'd.nidn']);
        foreach ($rows as $r) {
            $realisasi = Pertemuan::query()->where('kelas_id', $r->kelas_id)->count();
            $data = ['kelas' => (int) $r->kelas_id, 'dosen' => (int) $r->dosen_id, 'rencana' => (int) $r->rencana_pertemuan, 'realisasi' => $realisasi, 'sks' => (int) $r->sks, 'tahun' => $semester->tahun];
            yield new FeederRecord((string) $r->id, $r->kode.' '.$r->kelas.' — '.$r->nama, FeederRecord::hash($data), (object) $data);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{kelas: int, dosen: int, rencana: int, realisasi: int, sks: int, tahun: int} $r */
        $r = $record->model;
        $idDosen = $context->ref('dosen', $r->dosen, 'id_dosen');
        $idKelas = $context->ref('kelas', $r->kelas, 'id_kelas_kuliah');
        $idRegistrasi = $context->dryRun ? FeederContext::DRY : (string) $context->memo('penugasan:'.$idDosen.':'.$r->tahun, function () use ($context, $idDosen, $r) {
            $row = $context->get('GetListPenugasanDosen', "id_dosen='".self::quote($idDosen)."' and id_tahun_ajaran='".$r->tahun."'")[0] ?? null;

            return is_array($row) ? (string) ($row['id_registrasi_dosen'] ?? '') : '';
        });
        if ($idRegistrasi === '') {
            throw new MappingException(__('siakad::siakad.feeder.err.no_assignment', ['tahun' => $r->tahun]));
        }
        $data = ['id_registrasi_dosen' => $idRegistrasi, 'id_kelas_kuliah' => $idKelas, 'sks_substansi_total' => $r->sks,
            'rencana_minggu_pertemuan' => $r->rencana, 'realisasi_minggu_pertemuan' => $r->realisasi, 'id_jenis_evaluasi' => '1'];
        if (($id = $context->id('id_aktivitas_mengajar')) !== null) {
            $context->update('UpdateDosenPengajarKelasKuliah', ['id_aktivitas_mengajar' => $id], $data);

            return;
        }
        $context->keep('id_aktivitas_mengajar', $this->idFrom($context->insert('InsertDosenPengajarKelasKuliah', $data), 'id_aktivitas_mengajar', $context));
    }

    public function remove(MapRecord $map, FeederContext $context): void
    {
        $context->delete('DeleteDosenPengajarKelasKuliah', ['id_aktivitas_mengajar' => (string) $context->id('id_aktivitas_mengajar')]);
    }
}
