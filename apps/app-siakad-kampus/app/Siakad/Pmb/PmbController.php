<?php

declare(strict_types=1);

namespace App\Siakad\Pmb;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Orang\Models\Mahasiswa;
use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Pmb\Models\Pendaftar;
use App\Siakad\Situs\Publik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Public admission pages: registration form and status check (theme pages "pmb" and "pmb-status"). */
final class PmbController
{
    public function form(): View
    {
        $g = Gelombang::terbuka();

        return view('theme::pages.pmb', [
            'title' => __('siakad::siakad.pmb.public_title'),
            'gelombang' => $g !== null ? self::gelombang($g) : null,
            'prodi' => collect(Publik::prodi())->values()->all(),
            'pilihan' => Prodi::withoutDataScope()->where('aktif', true)->orderBy('kode')->get()->mapWithKeys(fn (Prodi $p) => [$p->id => $p->label()])->all(),
            'kelasProgram' => collect(Mahasiswa::KELAS_PROGRAM)->mapWithKeys(fn ($k) => [$k => __('siakad::siakad.mahasiswa.kelas_list.'.$k)])->all(),
            'aksi' => Publik::url('situs.pmb.daftar'),
            'cekStatus' => Publik::url('situs.pmb.status'),
            'tautan' => Publik::tautan(),
        ]);
    }

    public function daftar(Request $request, Pmb $pmb): RedirectResponse
    {
        $g = Gelombang::terbuka();
        abort_if($g === null, 404);
        // Bots fill every field; people never see this one.
        if ((string) $request->input('situs_web', '') !== '') {
            return redirect()->to(Publik::url('situs.pmb'));
        }
        $key = 'siakad-pmb:'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['nama' => __('siakad::siakad.pmb.too_many', ['minutes' => (int) ceil(RateLimiter::availableIn($key) / 60)])]);
        }

        $prodiIds = Prodi::withoutDataScope()->where('aktif', true)->pluck('id')->all();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:255'],
            'telepon' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/'],
            'nik' => ['nullable', 'digits:16'],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'tempat_lahir' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before:-10 years', 'after:1900-01-01'],
            'alamat' => ['required', 'string', 'max:1000'],
            'nama_ibu' => ['required', 'string', 'max:150'],
            'asal_sekolah' => ['required', 'string', 'max:150'],
            'tahun_lulus' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
            'prodi1_id' => ['required', 'integer', Rule::in($prodiIds)],
            'prodi2_id' => ['nullable', 'integer', Rule::in($prodiIds), 'different:prodi1_id'],
            'kelas_program' => ['required', Rule::in(Mahasiswa::KELAS_PROGRAM)],
            'foto' => ['nullable', 'image', 'max:2048', 'extensions:jpg,jpeg,png,webp'],
            'ijazah' => ['nullable', 'file', 'max:5120', 'extensions:pdf,jpg,jpeg,png'],
            'setuju' => ['accepted'],
        ], [], self::atribut());
        RateLimiter::hit($key, 3600);

        unset($data['foto'], $data['ijazah'], $data['setuju']);
        $p = $pmb->daftar($g, $data, $request->file('foto'), $request->file('ijazah'));

        return redirect()->to(Publik::url('situs.pmb.status').'?nomor='.urlencode($p->nomor))->with('pmb_terdaftar', $p->nomor);
    }

    public function status(Request $request): View
    {
        $nomor = trim((string) $request->query('nomor', ''));
        $lahir = trim((string) $request->query('tanggal_lahir', ''));
        $hasil = null;
        $dicari = $nomor !== '' && $lahir !== '';
        if ($dicari) {
            $key = 'siakad-pmb-status:'.$request->ip();
            abort_if(RateLimiter::tooManyAttempts($key, 20), 429);
            RateLimiter::hit($key, 600);
            $p = Pendaftar::withoutDataScope()->with(['gelombang', 'prodi1', 'prodi2', 'prodiDiterima'])->where('nomor', $nomor)->whereDate('tanggal_lahir', $lahir)->first();
            $hasil = $p !== null ? self::hasil($p) : null;
        }

        return view('theme::pages.pmb-status', [
            'title' => __('siakad::siakad.pmb.status_title'),
            'nomor' => $nomor,
            'tanggalLahir' => $lahir,
            'dicari' => $dicari,
            'hasil' => $hasil,
            'terdaftar' => session('pmb_terdaftar'),
            'aksi' => Publik::url('situs.pmb.status'),
            'formulir' => Publik::url('situs.pmb'),
            'tautan' => Publik::tautan(),
        ]);
    }

    /** @return array{nama: string, angkatan: int, mulai: string, selesai: string, biaya: string|null, keterangan: string|null} */
    public static function gelombang(Gelombang $g): array
    {
        return [
            'nama' => $g->nama,
            'angkatan' => $g->angkatan,
            'mulai' => $g->mulai->translatedFormat('j F Y'),
            'selesai' => $g->selesai->translatedFormat('j F Y'),
            'biaya' => $g->biaya !== null && (float) $g->biaya > 0 ? 'Rp'.number_format((float) $g->biaya, 0, ',', '.') : null,
            'keterangan' => $g->keterangan,
        ];
    }

    /** @return array{nomor: string, nama: string, status: string, status_label: string, gelombang: string, pilihan: list<string>, prodi_diterima: string|null, catatan: string|null, langkah: string} */
    private static function hasil(Pendaftar $p): array
    {
        return [
            'nomor' => $p->nomor,
            'nama' => $p->nama,
            'status' => $p->status,
            'status_label' => __('siakad::siakad.pmb.status_list.'.$p->status),
            'gelombang' => (string) $p->gelombang?->nama,
            'pilihan' => array_values(array_filter([$p->prodi1?->label(), $p->prodi2?->label()])),
            'prodi_diterima' => $p->prodiDiterima?->label(),
            'catatan' => in_array($p->status, [Pendaftar::DITERIMA, Pendaftar::DITOLAK], true) ? $p->catatan : null,
            'langkah' => __('siakad::siakad.pmb.next.'.$p->status),
        ];
    }

    /** @return array<string, string> */
    public static function atribut(): array
    {
        $keys = ['nama', 'email', 'telepon', 'nik', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'nama_ibu', 'asal_sekolah',
            'tahun_lulus', 'prodi1_id', 'prodi2_id', 'kelas_program', 'foto', 'ijazah', 'setuju'];

        return collect($keys)->mapWithKeys(fn ($k) => [$k => __('siakad::siakad.pmb.field.'.$k)])->all();
    }
}
