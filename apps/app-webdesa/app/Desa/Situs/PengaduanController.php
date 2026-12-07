<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Pengaduan\Alur;
use App\Desa\Pengaduan\Models\Pengaduan;
use App\Desa\Support\Kode;
use App\Desa\Support\Url;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Public complaints (spec 50 §11): form with ticket code, status by code, and an optional public list
 * (masked name, never contact details or photos).
 */
class PengaduanController
{
    public function index(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.menu_pengaduan'));
        $daftar = self::tampilPublik()
            ? Pengaduan::query()->publik()->orderByDesc('created_at')->paginate(10)->withQueryString()
            : null;

        return view('theme::pages.pengaduan', [
            'aktif' => self::aktif(),
            'daftar' => $daftar !== null ? $daftar->getCollection()->map(fn (Pengaduan $p) => self::kartu($p))->all() : null,
            'halaman' => $daftar !== null ? app(Situs::class)->halaman($daftar) : null,
            'tautan' => self::tautan(),
        ]);
    }

    public function form(): View|RedirectResponse
    {
        if (! self::aktif()) {
            return redirect()->to(Url::to('pengaduan'));
        }
        page_meta()->title(__('desa::desa.situs.buat_pengaduan'))->noindex();

        return view('theme::pages.pengaduan-form', [
            'kategori' => Pengaduan::kategoriOptions(),
            'tampil_publik' => self::tampilPublik(),
            'aksi' => Url::to('pengaduan.kirim'),
            'tautan' => self::tautan(),
        ]);
    }

    public function kirim(Request $request, Alur $alur): RedirectResponse
    {
        abort_unless(self::aktif(), 404);
        if (trim((string) $request->input('situs_web', '')) !== '') {
            return redirect()->to(Url::to('pengaduan.buat'));
        }
        $t = fn (string $k) => __('desa::desa.pengaduan.'.$k);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'telepon' => ['nullable', 'required_without:email', 'string', 'max:30', 'regex:/^[0-9 +\-]{6,30}$/'],
            'email' => ['nullable', 'required_without:telepon', 'email', 'max:150'],
            'kategori' => ['required', Rule::in(Pengaduan::KATEGORI)],
            'judul' => ['required', 'string', 'min:5', 'max:150'],
            'isi' => ['required', 'string', 'min:10', 'max:5000'],
            'publik' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'array', 'max:3'],
            'foto.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [], [
            'nama' => $t('nama'), 'telepon' => $t('telepon'), 'email' => $t('email'), 'kategori' => $t('kategori'),
            'judul' => $t('judul'), 'isi' => $t('isi'), 'foto' => $t('foto'), 'foto.*' => $t('foto'),
        ]);

        $foto = [];
        foreach ((array) $request->file('foto', []) as $file) {
            if ($file instanceof UploadedFile) {
                $foto[] = (string) $file->storeAs('desa/pengaduan', Str::random(40).'.'.$file->extension(), Pengaduan::DISK);
            }
        }
        $pengaduan = $alur->terima([...$data, 'publik' => self::tampilPublik() && (bool) ($data['publik'] ?? false)], $foto);

        return redirect()->to(Url::to('pengaduan.terkirim'))->with('desa_pengaduan_kode', $pengaduan->kode);
    }

    public function terkirim(Request $request): View|RedirectResponse
    {
        $kode = $request->session()->get('desa_pengaduan_kode');
        if (! is_string($kode)) {
            return redirect()->to(Url::to('pengaduan'));
        }
        page_meta()->title(__('desa::desa.situs.pengaduan_terkirim'))->noindex();

        return view('theme::pages.pengaduan-terkirim', ['kode' => $kode, 'status_url' => Url::to('pengaduan.status').'?kode='.$kode, 'tautan' => self::tautan()]);
    }

    /** Status by ticket code: what the reporter wrote and the response — never the name or contact details. */
    public function status(Request $request): View
    {
        page_meta()->title(__('desa::desa.situs.cek_pengaduan'))->noindex();
        $kode = Str::upper(trim((string) $request->query('kode', '')));
        $p = $kode !== '' && preg_match('/^[A-Z0-9]{6,12}$/', $kode) ? Pengaduan::query()->where('kode', $kode)->first() : null;

        return view('theme::pages.pengaduan-status', [
            'kode' => $kode,
            'pengaduan' => $p !== null ? [...self::kartu($p), 'kode' => $p->kode] : null,
            'aksi_cek' => Url::to('pengaduan.status'),
            'tautan' => self::tautan(),
        ]);
    }

    /** @return array{judul: string, isi: string, kategori: string, status: string, status_label: string, tanggal: string, nama: string, tanggapan: string|null, ditanggapi: string|null} */
    private static function kartu(Pengaduan $p): array
    {
        return [
            'judul' => $p->judul, 'isi' => $p->isi, 'kategori' => $p->kategoriLabel(),
            'status' => $p->status, 'status_label' => $p->statusLabel(),
            'tanggal' => Situs::tanggal($p->created_at->timezone(Situs::zona())),
            'nama' => Kode::namaSamar($p->nama),
            'tanggapan' => $p->tanggapan,
            'ditanggapi' => $p->ditanggapi_at !== null ? Situs::tanggal($p->ditanggapi_at->timezone(Situs::zona())) : null,
        ];
    }

    public static function aktif(): bool
    {
        return (bool) setting('desa.pengaduan.aktif', true);
    }

    public static function tampilPublik(): bool
    {
        return (bool) setting('desa.pengaduan.tampil_publik', true);
    }

    /** @return array{pengaduan: string, buat: string, status: string} */
    public static function tautan(): array
    {
        return ['pengaduan' => Url::to('pengaduan'), 'buat' => Url::to('pengaduan.buat'), 'status' => Url::to('pengaduan.status')];
    }
}
