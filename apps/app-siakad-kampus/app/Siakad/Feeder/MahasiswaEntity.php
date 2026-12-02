<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Orang\Models\Mahasiswa;
use Digitalku\Modules\Feeder\Contracts\CheckableEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\References;

/**
 * Students: InsertBiodataMahasiswa (→ id_mahasiswa) then InsertRiwayatPendidikanMahasiswa
 * (→ id_registrasi_mahasiswa); later changes go to UpdateBiodataMahasiswa.
 */
class MahasiswaEntity extends Entity implements CheckableEntity
{
    /** Local religion → Feeder id_agama when the reference table is not pulled yet. */
    private const AGAMA = ['islam' => 1, 'kristen' => 2, 'katolik' => 3, 'hindu' => 4, 'buddha' => 5, 'khonghucu' => 6, 'lainnya' => 99];

    /** Names to look up in the pulled Feeder reference "agama" (spellings differ: Katholik, Budha, …). */
    private const AGAMA_NAMES = ['islam' => ['islam'], 'kristen' => ['kristen', 'protestan'], 'katolik' => ['katolik', 'katholik'], 'hindu' => ['hindu'],
        'buddha' => ['buddha', 'budha'], 'khonghucu' => ['khonghucu', 'konghucu', 'kong hu cu'], 'lainnya' => ['lainnya', 'lain']];

    /** Entry type → names in the reference "jenis_daftar" (fallback 1 = peserta didik baru, 2 = pindahan). */
    private const JENIS_DAFTAR = ['baru' => [['peserta didik baru'], '1'], 'pindahan' => [['pindahan'], '2']];

    public function key(): string
    {
        return 'mahasiswa';
    }

    public function order(): int
    {
        return 40;
    }

    public function records(array $options): iterable
    {
        foreach (Mahasiswa::withoutDataScope()->with('semesterMasuk')->orderBy('nim')->get() as $m) {
            yield new FeederRecord((string) $m->id, $m->nim.' '.$m->nama, FeederRecord::hash($this->biodata($m) + ['nim' => $m->nim, 'prodi' => $m->prodi_id, 'masuk' => $m->status_masuk, 'jalur' => $m->id_jalur_masuk]), $m);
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
            __('siakad::siakad.mahasiswa.kelurahan') => $bio['kelurahan'], __('siakad::siakad.mahasiswa.wilayah') => $bio['id_wilayah'] === '000000' ? null : $bio['id_wilayah'],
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
                'id_mahasiswa' => $idMahasiswa, 'nim' => $m->nim, 'id_jenis_daftar' => $this->jenisDaftar($m),
                'id_periode_masuk' => $periode, 'tanggal_daftar' => ($m->semesterMasuk->mulai ?? now()->setDate($m->angkatan, 9, 1))->format('Y-m-d'),
                'id_perguruan_tinggi' => $this->idPt($context), 'id_prodi' => $idProdi,
            ] + ($m->id_jalur_masuk ? ['id_jalur_daftar' => $m->id_jalur_masuk] : []);
            $id = $this->idFrom($context->insert('InsertRiwayatPendidikanMahasiswa', $riwayat), 'id_registrasi_mahasiswa', $context);
            $context->keep('id_registrasi_mahasiswa', $id);
            if (! $context->dryRun) {
                $m->forceFill(['feeder_id' => $id])->saveQuietly();
            }
        }
    }

    private function agama(Mahasiswa $m): int|string|null
    {
        $key = (string) $m->agama;
        if (! isset(self::AGAMA[$key])) {
            return null;
        }
        $id = app(References::class)->match('agama', self::AGAMA_NAMES[$key]);

        return $id !== null ? (is_numeric($id) ? (int) $id : $id) : self::AGAMA[$key];
    }

    private function jenisDaftar(Mahasiswa $m): string
    {
        [$names, $fallback] = self::JENIS_DAFTAR[$m->status_masuk] ?? self::JENIS_DAFTAR['baru'];

        return app(References::class)->match('jenis_daftar', $names) ?? $fallback;
    }

    /** @return array<string, mixed> */
    private function biodata(Mahasiswa $m): array
    {
        return [
            'nama_mahasiswa' => $m->nama, 'jenis_kelamin' => $m->jenis_kelamin, 'tempat_lahir' => $m->tempat_lahir,
            'tanggal_lahir' => $m->tanggal_lahir?->format('Y-m-d'), 'id_agama' => $this->agama($m),
            'nik' => $m->nik, 'nisn' => $m->nisn, 'kewarganegaraan' => $m->kewarganegaraan ?: 'ID',
            'kelurahan' => $m->kelurahan, 'id_wilayah' => $m->id_wilayah ?: (string) setting('feeder.mapping.id_wilayah', '000000'), 'penerima_kps' => 0,
            'nama_ibu_kandung' => $m->nama_ibu, 'email' => $m->email, 'handphone' => $m->telepon,
        ];
    }

    public function check(FeederRecord $record, FeederContext $context): array
    {
        /** @var Mahasiswa $m */
        $m = $record->model;
        $local = array_intersect_key($this->biodata($m), array_flip(['nama_mahasiswa', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'id_agama', 'nik', 'nama_ibu_kandung', 'kelurahan', 'id_wilayah']));
        $row = $context->get('GetBiodataMahasiswa', "id_mahasiswa='".self::quote((string) $context->id('id_mahasiswa'))."'")[0] ?? null;

        return $this->differences($local, $row);
    }
}
