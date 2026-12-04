<?php

declare(strict_types=1);

namespace App\Siakad\Pmb;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Akademik\Models\Semester;
use App\Siakad\Orang\Akun;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Pmb\Models\Pendaftar;
use App\Siakad\Pmb\Notifications\StatusPendaftaran;
use App\Siakad\Support\ValidPattern;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/** New student admission: online registration, verification, decision and enrolment (spec 22 §2). */
class Pmb
{
    /**
     * Register an applicant in the open wave.
     *
     * @param  array<string, mixed>  $data  validated form values
     */
    public function daftar(Gelombang $gelombang, array $data, ?UploadedFile $foto, ?UploadedFile $ijazah): Pendaftar
    {
        $berkas = [
            'berkas_foto' => $foto?->store('pmb', Pendaftar::DISK),
            'berkas_ijazah' => $ijazah?->store('pmb', Pendaftar::DISK),
        ];

        for ($attempt = 0; ; $attempt++) {
            try {
                $pendaftar = DB::transaction(fn () => Pendaftar::withoutDataScope()->forceCreate([
                    ...$data, ...$berkas,
                    'nomor' => Pendaftar::nomorBaru($gelombang->angkatan),
                    'gelombang_id' => $gelombang->id,
                    'status' => Pendaftar::BARU,
                ]));
                break;
            } catch (QueryException $e) {
                // Two applicants at the same moment got the same number: take the next one.
                if ($attempt >= 4 || ! str_contains(strtolower($e->getMessage()), 'unique')) {
                    throw $e;
                }
            }
        }

        $this->kabari($pendaftar);

        return $pendaftar;
    }

    public function verifikasi(Pendaftar $p): void
    {
        $this->harus($p, [Pendaftar::BARU]);
        $p->forceFill(['status' => Pendaftar::DIVERIFIKASI])->save();
    }

    public function terima(Pendaftar $p, int $prodiId, ?string $catatan = null): void
    {
        $this->harus($p, [Pendaftar::BARU, Pendaftar::DIVERIFIKASI]);
        if (! in_array($prodiId, array_filter([$p->prodi1_id, $p->prodi2_id]), true)) {
            throw ValidationException::withMessages(['prodi' => __('siakad::siakad.pmb.prodi_not_chosen')]);
        }
        $p->forceFill(['status' => Pendaftar::DITERIMA, 'prodi_diterima_id' => $prodiId, 'catatan' => $this->teks($catatan), 'keputusan_at' => now()])->save();
        $this->kabari($p);
    }

    public function tolak(Pendaftar $p, ?string $catatan = null): void
    {
        $this->harus($p, [Pendaftar::BARU, Pendaftar::DIVERIFIKASI]);
        $p->forceFill(['status' => Pendaftar::DITOLAK, 'prodi_diterima_id' => null, 'catatan' => $this->teks($catatan), 'keputusan_at' => now()])->save();
        $this->kabari($p);
    }

    /** Suggested NIM: intake year + program code + 3-digit sequence, e.g. 202755201001. */
    public function saranNim(Pendaftar $p): string
    {
        $prodi = Prodi::withoutDataScope()->find($p->prodi_diterima_id);
        $prefix = ($p->gelombang->angkatan ?? now()->year).($prodi->kode ?? '');
        $n = Mahasiswa::withoutDataScope()->where('nim', 'like', $prefix.'%')->count() + 1;
        do {
            $nim = $prefix.str_pad((string) $n++, 3, '0', STR_PAD_LEFT);
        } while (Mahasiswa::withoutDataScope()->where('nim', $nim)->exists());

        return $nim;
    }

    /**
     * Enrol an accepted applicant: student record + sign-in account.
     *
     * @return array{mahasiswa: Mahasiswa, password: string|null}
     */
    public function jadikanMahasiswa(Pendaftar $p, string $nim): array
    {
        $this->harus($p, [Pendaftar::DITERIMA]);
        if ($p->mahasiswa_id !== null) {
            throw ValidationException::withMessages(['nim' => __('siakad::siakad.pmb.already_student')]);
        }
        $rules = ['required', 'string', 'max:30', Rule::unique('sia_mahasiswa', 'nim')];
        if (($pattern = (string) setting('akademik.mahasiswa.nim_pattern', '')) !== '') {
            $rules[] = 'regex:'.ValidPattern::compile($pattern);
        }
        Validator::make(['nim' => trim($nim)], ['nim' => $rules], [], ['nim' => 'NIM'])->validate();

        return DB::transaction(function () use ($p, $nim) {
            $m = Mahasiswa::withoutDataScope()->forceCreate([
                'nim' => trim($nim), 'nama' => $p->nama, 'prodi_id' => $p->prodi_diterima_id,
                'angkatan' => $p->gelombang->angkatan ?? now()->year, 'semester_masuk_id' => Semester::active()?->id,
                'kelas_program' => $p->kelas_program, 'status' => 'aktif', 'status_masuk' => 'baru', 'jalur_masuk' => 'PMB '.$p->gelombang?->nama,
                'email' => $p->email, 'telepon' => $p->telepon, 'nik' => $p->nik, 'jenis_kelamin' => $p->jenis_kelamin,
                'tempat_lahir' => $p->tempat_lahir, 'tanggal_lahir' => $p->tanggal_lahir, 'alamat' => $p->alamat, 'nama_ibu' => $p->nama_ibu,
            ]);
            $akun = app(Akun::class)->sync(null, $m->nim, $m->nama, $m->email, 'mahasiswa', true, 'nim');
            $m->tautkanAkun((int) $akun['user']->getKey());
            $p->forceFill(['mahasiswa_id' => $m->id])->save();

            return ['mahasiswa' => $m, 'password' => $akun['password']];
        });
    }

    /** @param  list<string>  $allowed */
    private function harus(Pendaftar $p, array $allowed): void
    {
        if (! in_array($p->status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => __('siakad::siakad.pmb.wrong_status')]);
        }
    }

    private function teks(?string $value): ?string
    {
        return $value !== null && trim($value) !== '' ? mb_substr(trim($value), 0, 2000) : null;
    }

    /** E-mail the applicant (registration number or decision). A mail failure must not undo the registration. */
    private function kabari(Pendaftar $p): void
    {
        if ($p->email === null || $p->email === '') {
            return;
        }
        try {
            Notification::route('mail', $p->email)->notify(new StatusPendaftaran($p));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
