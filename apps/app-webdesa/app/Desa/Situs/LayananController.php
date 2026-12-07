<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Penduduk\Models\Penduduk;
use App\Desa\Support\Url;
use App\Desa\Surat\Alur;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Models\Surat;
use App\Desa\Surat\SuratController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Public letter service (spec 50 §10): residents verify with NIK + date of birth (nothing personal is shown
 * before that), fill the request and get a tracking code; status check, download and authenticity check.
 */
class LayananController
{
    private const SESI = 'desa_layanan';

    private const MENIT_SESI = 20;

    public function index(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_layanan'));

        return view('theme::pages.layanan', [
            'online' => self::online(),
            'jenis' => JenisSurat::query()->online()->orderBy('urutan')->orderBy('nama')->get()->map(fn (JenisSurat $j) => [
                'nama' => $j->nama, 'syarat' => $j->daftarSyarat(), 'perlu_ttd' => $j->perlu_ttd,
                'url' => Url::to('layanan.ajukan').'?jenis='.$j->slug,
            ])->all(),
            'tautan' => self::tautan(),
        ]);
    }

    public function ajukan(Request $request): View|RedirectResponse
    {
        page_meta()->title(__('desa::desa.situs.ajukan_surat'))->noindex();
        if (! self::online()) {
            return redirect()->to(Url::to('layanan'));
        }
        $sesi = $this->sesi($request);
        if ($sesi !== null) {
            [$penduduk, $jenis] = $sesi;

            return view('theme::pages.surat-ajukan', [
                'tahap' => 'isian',
                'pemohon' => $penduduk->nama,
                'jenis' => ['nama' => $jenis->nama, 'syarat' => $jenis->daftarSyarat(), 'perlu_ttd' => $jenis->perlu_ttd],
                'isian' => $jenis->daftarIsian(),
                'aksi' => Url::to('layanan.kirim'),
                'keluar' => Url::to('layanan.keluar'),
                'tautan' => self::tautan(),
            ]);
        }

        return view('theme::pages.surat-ajukan', [
            'tahap' => 'verifikasi',
            'opsi_jenis' => JenisSurat::query()->online()->orderBy('urutan')->orderBy('nama')->get()->map(fn (JenisSurat $j) => ['slug' => $j->slug, 'nama' => $j->nama])->all(),
            'jenis_dipilih' => (string) $request->query('jenis', ''),
            'aksi' => Url::to('layanan.verifikasi'),
            'tautan' => self::tautan(),
        ]);
    }

    public function verifikasi(Request $request): RedirectResponse
    {
        abort_unless(self::online(), 404);
        $kembali = redirect()->to(Url::to('layanan.ajukan').'?jenis='.urlencode((string) $request->input('jenis')));
        if (trim((string) $request->input('situs_web', '')) !== '') {
            return $kembali;
        }
        $t = fn (string $k) => __('desa::desa.situs.'.$k);
        $data = $request->validate([
            'nik' => ['required', 'string', 'regex:/^[0-9 ]{16,20}$/'],
            'tanggal_lahir' => ['required', 'date'],
            'jenis' => ['required', 'string', 'max:170'],
        ], [], ['nik' => $t('nik'), 'tanggal_lahir' => $t('tanggal_lahir'), 'jenis' => $t('jenis_surat')]);

        $jenis = JenisSurat::query()->online()->where('slug', $data['jenis'])->first();
        $penduduk = Penduduk::query()->hidup()->nik($data['nik'])->first();
        // One generic message: never reveal whether the NIK exists.
        if ($jenis === null || $penduduk === null || $penduduk->tanggal_lahir->toDateString() !== date('Y-m-d', (int) strtotime($data['tanggal_lahir']))) {
            return $kembali->withInput($request->except('nik'))->withErrors(['nik' => $t('verifikasi_gagal')]);
        }
        $request->session()->regenerate();
        $request->session()->put(self::SESI, ['penduduk' => $penduduk->id, 'jenis' => $jenis->id, 'sampai' => now()->addMinutes(self::MENIT_SESI)->getTimestamp()]);

        return redirect()->to(Url::to('layanan.ajukan'));
    }

    public function kirim(Request $request, Alur $alur): RedirectResponse
    {
        abort_unless(self::online(), 404);
        $sesi = $this->sesi($request);
        if ($sesi === null) {
            return redirect()->to(Url::to('layanan.ajukan'))->withErrors(['nik' => __('desa::desa.situs.sesi_habis')]);
        }
        [$penduduk, $jenis] = $sesi;
        if (trim((string) $request->input('situs_web', '')) !== '') {
            return redirect()->to(Url::to('layanan.ajukan'));
        }
        $t = fn (string $k) => __('desa::desa.situs.'.$k);
        $data = $request->validate([
            ...$jenis->aturanIsian(),
            'email' => ['nullable', 'email', 'max:150'],
            'telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +\-]{6,30}$/'],
            'lampiran' => ['nullable', 'array', 'max:3'],
            'lampiran.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ], [], [...$jenis->labelIsian(), 'email' => $t('email'), 'telepon' => $t('telepon'), 'lampiran' => $t('lampiran'), 'lampiran.*' => $t('lampiran')]);

        $lampiran = [];
        foreach ((array) $request->file('lampiran', []) as $file) {
            if ($file instanceof UploadedFile) {
                $lampiran[] = (string) $file->storeAs('desa/surat/lampiran', Str::random(40).'.'.$file->extension(), Surat::DISK);
            }
        }
        $surat = $alur->ajukan($penduduk, $jenis, (array) ($data['isian'] ?? []), $data['email'] ?? null, $data['telepon'] ?? null, $lampiran);
        $request->session()->forget(self::SESI);

        return redirect()->to(Url::to('layanan.terkirim'))->with('desa_surat_kode', $surat->kode);
    }

    public function keluar(Request $request): RedirectResponse
    {
        $request->session()->forget(self::SESI);

        return redirect()->to(Url::to('layanan.ajukan'));
    }

    public function terkirim(Request $request): View|RedirectResponse
    {
        $kode = $request->session()->get('desa_surat_kode');
        if (! is_string($kode)) {
            return redirect()->to(Url::to('layanan'));
        }
        page_meta()->title(__('desa::desa.situs.pengajuan_terkirim'))->noindex();

        return view('theme::pages.surat-terkirim', ['kode' => $kode, 'status_url' => Url::to('layanan.status').'?kode='.$kode, 'tautan' => self::tautan()]);
    }

    /** Status by tracking code: letter type and status only — no personal data. */
    public function status(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.cek_status'))->noindex();
        $kode = Str::upper(trim((string) $request->query('kode', '')));
        $surat = $kode !== '' && preg_match('/^[A-Z0-9]{6,12}$/', $kode) ? Surat::query()->with('jenis')->where('kode', $kode)->first() : null;

        return view('theme::pages.surat-status', [
            'kode' => $kode,
            'surat' => $surat !== null ? [
                'kode' => $surat->kode, 'jenis' => $surat->jenis->nama, 'status' => $surat->status, 'status_label' => $surat->statusLabel(),
                'diajukan' => Situs::tanggal($surat->created_at->timezone(Situs::zona())),
                'selesai' => $surat->selesai_at !== null ? Situs::tanggal($surat->selesai_at->timezone(Situs::zona())) : null,
                'alasan_tolak' => $surat->status === Surat::DITOLAK ? $surat->alasan_tolak : null,
                'bisa_unduh' => $surat->selesai(),
            ] : null,
            'aksi_cek' => Url::to('layanan.status'),
            'aksi_unduh' => Url::to('layanan.unduh'),
            'tautan' => self::tautan(),
        ]);
    }

    /** Download a finished letter with tracking code + date of birth. */
    public function unduh(Request $request): StreamedResponse|RedirectResponse
    {
        $data = $request->validate(['kode' => ['required', 'string', 'max:12'], 'tanggal_lahir' => ['required', 'date']], [], [
            'kode' => __('desa::desa.situs.kode_pelacakan'), 'tanggal_lahir' => __('desa::desa.situs.tanggal_lahir'),
        ]);
        $kode = Str::upper(trim($data['kode']));
        $surat = Surat::query()->with('penduduk', 'jenis')->where('kode', $kode)->first();
        if ($surat === null || ! $surat->selesai() || $surat->penduduk->tanggal_lahir->toDateString() !== date('Y-m-d', (int) strtotime($data['tanggal_lahir']))
            || ! Storage::disk(Surat::DISK)->exists((string) $surat->berkas)) {
            return redirect()->to(Url::to('layanan.status').'?kode='.urlencode($kode))->withErrors(['tanggal_lahir' => __('desa::desa.situs.unduh_gagal')], 'unduh');
        }

        return Storage::disk(Surat::DISK)->download((string) $surat->berkas, SuratController::namaBerkas($surat));
    }

    /** QR target: is this letter genuine? Masked name only. */
    public function cek(string $kode): View
    {
        page_meta()->title(__('desa::desa.situs.cek_keaslian'))->noindex();
        $surat = preg_match('/^[A-Za-z0-9]{32}$/', $kode) ? Surat::query()->with('jenis', 'penduduk')->where('kode_verifikasi', $kode)->where('status', Surat::SELESAI)->first() : null;

        return view('theme::pages.surat-cek', [
            'surat' => $surat !== null ? [
                'jenis' => $surat->jenis->nama, 'nomor' => $surat->nomor,
                'tanggal' => $surat->tanggal_surat !== null ? Situs::tanggal($surat->tanggal_surat) : null,
                'nama' => Surat::namaSamar($surat->penduduk->nama),
                'penandatangan' => $surat->penandatangan !== null ? trim(($surat->penandatangan['jabatan'] ?? '').' — '.($surat->penandatangan['nama'] ?? ''), ' —') : null,
            ] : null,
            'tautan' => self::tautan(),
        ]);
    }

    public static function online(): bool
    {
        return (bool) setting('desa.layanan.online', true);
    }

    /** @return array{layanan: string, ajukan: string, status: string} */
    public static function tautan(): array
    {
        return ['layanan' => Url::to('layanan'), 'ajukan' => Url::to('layanan.ajukan'), 'status' => Url::to('layanan.status')];
    }

    /** @return array{0: Penduduk, 1: JenisSurat}|null verified resident + chosen type, while the session is fresh */
    private function sesi(Request $request): ?array
    {
        $s = $request->session()->get(self::SESI);
        if (! is_array($s) || ($s['sampai'] ?? 0) < now()->getTimestamp()) {
            return null;
        }
        $p = Penduduk::query()->hidup()->find($s['penduduk'] ?? 0);
        $j = JenisSurat::query()->online()->find($s['jenis'] ?? 0);

        return $p !== null && $j !== null ? [$p, $j] : null;
    }
}
