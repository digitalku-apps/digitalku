<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;

/**
 * Students: InsertBiodataMahasiswa (→ id_mahasiswa) then InsertRiwayatPendidikanMahasiswa
 * (→ id_registrasi_mahasiswa); later changes go to UpdateBiodataMahasiswa.
 */
class MahasiswaEntity extends Entity
{
    /** Local religion → Feeder id_agama. */
    private const AGAMA = ['islam' => 1, 'kristen' => 2, 'katolik' => 3, 'hindu' => 4, 'buddha' => 5, 'khonghucu' => 6, 'lainnya' => 99];

    public function key(): string
    {
        return 'mahasiswa';
    }

    public function order(): int
    {
        return 40;
    }

    public function records(): iterable
    {
        foreach (Mahasiswa::withoutDataScope()->with('semesterMasuk')->orderBy('nim')->get() as $m) {
            yield new FeederRecord((string) $m->id, $m->nim.' '.$m->nama, FeederRecord::hash($this->biodata($m) + ['nim' => $m->nim, 'prodi' => $m->prodi_id]), $m);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var Mahasiswa $m */
        $m = $record->model;
        $bio = $this->biodata($m);
        $this->required([
            __('siakad::siakad.dosen.jenis_kelamin') => $bio['jenis_kelamin'], __('siakad::siakad.mahasiswa.tempat_lahir') => $bio['tempat_lahir'],
            __('siakad::siakad.mahasiswa.tanggal_lahir') => $bio['tanggal_lahir'], __('siakad::siakad.mahasiswa.agama') => $bio['id_agama'],
            'NIK' => strlen((string) $bio['nik']) === 16 ? $bio['nik'] : null, __('siakad::siakad.mahasiswa.nama_ibu') => $bio['nama_ibu_kandung'],
        ]);
        $idProdi = $context->ref('prodi', $m->prodi_id, 'id_prodi');

        if (($idMahasiswa = $context->id('id_mahasiswa')) !== null) {
            $context->update('UpdateBiodataMahasiswa', ['id_mahasiswa' => $idMahasiswa], $bio);
        } else {
            $idMahasiswa = $this->idFrom($context->insert('InsertBiodataMahasiswa', $bio), 'id_mahasiswa', $context);
            $context->keep('id_mahasiswa', $idMahasiswa);
        }

        if ($context->id('id_registrasi_mahasiswa') === null) {
            $periode = $m->semesterMasuk->kode ?? $m->angkatan.'1';
            $riwayat = [
                'id_mahasiswa' => $idMahasiswa, 'nim' => $m->nim, 'id_jenis_daftar' => $m->status_masuk === 'pindahan' ? '2' : '1',
                'id_periode_masuk' => $periode, 'tanggal_daftar' => ($m->semesterMasuk->mulai ?? now()->setDate($m->angkatan, 9, 1))->format('Y-m-d'),
                'id_perguruan_tinggi' => $this->idPt($context), 'id_prodi' => $idProdi,
            ];
            $id = $this->idFrom($context->insert('InsertRiwayatPendidikanMahasiswa', $riwayat), 'id_registrasi_mahasiswa', $context);
            $context->keep('id_registrasi_mahasiswa', $id);
            if (! $context->dryRun) {
                $m->forceFill(['feeder_id' => $id])->saveQuietly();
            }
        }
    }

    /** @return array<string, mixed> */
    private function biodata(Mahasiswa $m): array
    {
        return [
            'nama_mahasiswa' => $m->nama, 'jenis_kelamin' => $m->jenis_kelamin, 'tempat_lahir' => $m->tempat_lahir,
            'tanggal_lahir' => $m->tanggal_lahir?->format('Y-m-d'), 'id_agama' => self::AGAMA[(string) $m->agama] ?? null,
            'nik' => $m->nik, 'nisn' => $m->nisn, 'kewarganegaraan' => $m->kewarganegaraan ?: 'ID',
            'kelurahan' => '-', 'id_wilayah' => (string) setting('feeder.mapping.id_wilayah', '000000'), 'penerima_kps' => 0,
            'nama_ibu_kandung' => $m->nama_ibu, 'email' => $m->email, 'handphone' => $m->telepon,
        ];
    }
}
