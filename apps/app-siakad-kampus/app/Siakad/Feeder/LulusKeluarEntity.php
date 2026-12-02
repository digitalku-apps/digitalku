<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Nilai\Rekap;
use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Modules\Feeder\Contracts\CheckableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;

/**
 * Graduated / dropped-out students: Insert/UpdateMahasiswaLulusDO. Graduates
 * need the yudisium decree (number + date); the exit date and term come from the
 * status history.
 */
class LulusKeluarEntity extends Entity implements CheckableEntity
{
    /** Local status → Feeder id_jenis_keluar. */
    public const JENIS_KELUAR = ['lulus' => '1', 'dikeluarkan' => '3', 'mengundurkan_diri' => '4', 'wafat' => '6'];

    public function key(): string
    {
        return 'lulus_keluar';
    }

    public function order(): int
    {
        return 100;
    }

    public function records(array $options): iterable
    {
        foreach (Mahasiswa::withoutDataScope()->whereIn('status', array_keys(self::JENIS_KELUAR))->orderBy('nim')->get() as $m) {
            $data = $this->data($m);
            yield new FeederRecord((string) $m->id, $m->nim.' '.$m->nama.' · '.__('siakad::siakad.mahasiswa.status_list.'.$m->status), FeederRecord::hash($data), (object) ($data + ['mahasiswa_id' => $m->id, 'status' => $m->status]));
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var object{mahasiswa_id: int, status: string, tanggal_keluar: string|null, nomor_sk_yudisium: string|null, tanggal_sk_yudisium: string|null} $r */
        $r = $record->model;
        $required = [__('siakad::siakad.feeder.tanggal_keluar') => $r->tanggal_keluar];
        if ($r->status === 'lulus') {
            $required += [__('siakad::siakad.mahasiswa.nomor_sk_yudisium') => $r->nomor_sk_yudisium, __('siakad::siakad.mahasiswa.tanggal_sk_yudisium') => $r->tanggal_sk_yudisium];
        }
        $this->required($required);
        $id = $context->ref('mahasiswa', $r->mahasiswa_id, 'id_registrasi_mahasiswa');
        $data = array_diff_key((array) $r, ['mahasiswa_id' => true, 'status' => true]);
        if ($context->id('id_registrasi_mahasiswa') !== null) {
            $context->update('UpdateMahasiswaLulusDO', ['id_registrasi_mahasiswa' => $id], $data);
        } else {
            $context->insert('InsertMahasiswaLulusDO', ['id_registrasi_mahasiswa' => $id] + $data);
        }
        $context->keep('id_registrasi_mahasiswa', $id);
    }

    public function check(FeederRecord $record, FeederContext $context): array
    {
        $local = array_intersect_key((array) $record->model, array_flip(['id_jenis_keluar', 'tanggal_keluar', 'nomor_sk_yudisium', 'ipk']));
        $row = $context->get('GetListMahasiswaLulusDO', "id_registrasi_mahasiswa='".self::quote((string) $context->id('id_registrasi_mahasiswa'))."'")[0] ?? null;

        return $this->differences($local, $row);
    }

    /** @return array<string, mixed> */
    private function data(Mahasiswa $m): array
    {
        $change = $m->riwayatStatus()->where('ke', $m->status)->first();
        $tanggal = $m->status === 'lulus' ? ($m->tanggal_lulus?->format('Y-m-d') ?? $change?->tanggal?->format('Y-m-d')) : $change?->tanggal?->format('Y-m-d');
        $periode = $change?->semester_id !== null ? Semester::query()->whereKey($change->semester_id)->value('kode') : Semester::active()?->kode;

        return [
            'id_jenis_keluar' => self::JENIS_KELUAR[$m->status], 'tanggal_keluar' => $tanggal, 'id_periode_keluar' => $periode,
            'keterangan' => $change?->keterangan, 'nomor_sk_yudisium' => $m->status === 'lulus' ? $m->nomor_sk_yudisium : null,
            'tanggal_sk_yudisium' => $m->status === 'lulus' ? $m->tanggal_sk_yudisium?->format('Y-m-d') : null,
            'ipk' => (float) (app(Rekap::class)->ipk($m)['ipk'] ?? 0), 'nomor_ijazah' => $m->status === 'lulus' ? $m->nomor_ijazah : null,
        ];
    }
}
