<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Keuangan\Models\Tagihan;
use App\Siakad\Krs\Models\Krs;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Orang\Models\MahasiswaStatus;
use Digitalku\Modules\Feeder\Contracts\CheckableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Illuminate\Support\Facades\DB;

/**
 * Student activity per term (AKM): Insert/UpdatePerkuliahanMahasiswa with the
 * status (A aktif = approved KRS, C cuti, N non-aktif), IPS, IPK as of that term,
 * credits taken / passed and the term's billed tuition.
 */
class AktivitasKuliahEntity extends Entity implements CheckableEntity
{
    public function key(): string
    {
        return 'aktivitas_kuliah';
    }

    public function order(): int
    {
        return 90;
    }

    public function records(array $options): iterable
    {
        $semester = $this->semester($options);
        if ($semester === null) {
            return;
        }
        $krs = DB::table('sia_krs as k')->join('sia_krs_detail as d', 'd.krs_id', '=', 'k.id')
            ->where('k.semester_id', $semester->id)->where('k.status', Krs::DISETUJUI)
            ->groupBy('k.mahasiswa_id')->selectRaw('k.mahasiswa_id, sum(d.sks) as sks')->pluck('sks', 'mahasiswa_id');
        $cuti = MahasiswaStatus::query()->where('semester_id', $semester->id)->where('ke', 'cuti')->pluck('mahasiswa_id')->flip();
        $students = Mahasiswa::withoutDataScope()->with('semesterMasuk')
            ->where(fn ($q) => $q->whereIn('id', $krs->keys())->orWhereIn('status', ['aktif', 'cuti', 'non_aktif']))
            ->orderBy('nim')->get();

        foreach ($students as $m) {
            $masuk = $m->semesterMasuk->kode ?? $m->angkatan.'1';
            if (! $krs->has($m->id) && $masuk > $semester->kode) {
                continue; // not enrolled yet in that term
            }
            $data = $this->data($m, $semester, (int) ($krs[$m->id] ?? 0), $krs->has($m->id) ? 'A' : ($cuti->has($m->id) || ($semester->aktif && $m->status === 'cuti') ? 'C' : 'N'));
            yield new FeederRecord($m->id.':'.$semester->id, $m->nim.' '.$m->nama.' · '.$semester->kode.' · '.$data['id_status_mahasiswa'], FeederRecord::hash($data), (object) ($data + ['mahasiswa_id' => $m->id]));
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{mahasiswa_id: int, id_semester: string} $r */
        $r = $record->model;
        $key = ['id_registrasi_mahasiswa' => $context->ref('mahasiswa', $r->mahasiswa_id, 'id_registrasi_mahasiswa'), 'id_semester' => $r->id_semester];
        $data = array_diff_key((array) $r, ['mahasiswa_id' => true]);
        if ($context->id('id_semester') !== null) {
            $context->update('UpdatePerkuliahanMahasiswa', $key, array_diff_key($data, $key));
        } else {
            $context->insert('InsertPerkuliahanMahasiswa', $key + $data);
        }
        foreach ($key as $field => $value) {
            $context->keep($field, $value);
        }
    }

    public function check(FeederRecord $record, FeederContext $context): array
    {
        /** @var object{mahasiswa_id: int, id_semester: string} $r */
        $r = $record->model;
        $filter = "id_registrasi_mahasiswa='".self::quote((string) $context->id('id_registrasi_mahasiswa'))."' and id_semester='".self::quote($r->id_semester)."'";
        $local = array_diff_key((array) $r, ['mahasiswa_id' => true, 'id_semester' => true]);

        return $this->differences($local, $context->get('GetListPerkuliahanMahasiswa', $filter)[0] ?? null);
    }

    /** @return array{id_semester: string, id_status_mahasiswa: string, ips: float, ipk: float, sks_semester: int, total_sks: int, biaya_kuliah_smt: float} */
    private function data(Mahasiswa $m, Semester $semester, int $sks, string $status): array
    {
        $rekap = app(Rekap::class);
        $ipk = $rekap->ipk($m, $semester);
        $biaya = (float) Tagihan::withoutDataScope()->where('mahasiswa_id', $m->id)->where('semester_id', $semester->id)->sum('total');

        return [
            'id_semester' => $semester->kode, 'id_status_mahasiswa' => $status,
            'ips' => $status === 'A' ? (float) ($rekap->ips($m, $semester)['ip'] ?? 0) : 0.0, 'ipk' => (float) ($ipk['ipk'] ?? 0),
            'sks_semester' => $sks, 'total_sks' => $ipk['sks'], 'biaya_kuliah_smt' => $biaya,
        ];
    }
}
