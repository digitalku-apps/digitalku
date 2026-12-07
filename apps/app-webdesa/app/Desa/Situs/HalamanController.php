<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use App\Desa\Halaman\Mail\PesanKontak;
use App\Desa\Halaman\Models\Halaman;
use App\Desa\Profil\Models\Profil;
use App\Desa\Support\Url;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Static pages and the contact page with its form (spec 50 §12). */
class HalamanController
{
    public function __construct(private readonly Situs $situs) {}

    public function halaman(string $slug): View
    {
        $h = Halaman::query()->terbit()->where('slug', $slug)->firstOrFail();
        page_meta()->title($h->judul)->description(Str::limit(trim(html_entity_decode(strip_tags((string) $h->isi))), 160) ?: null)
            ->canonical(Url::to('halaman', ['slug' => $h->slug]));

        return view('theme::pages.halaman', [
            'layout' => $h->layout,
            'halaman' => ['judul' => $h->judul, 'isi' => ProfilController::html($h->isi), 'diperbarui' => Situs::waktu($h->updated_at)],
        ]);
    }

    public function kontak(): View
    {
        page_meta()->title(__('desa::desa.situs.menu_kontak'));
        $profil = Profil::data();

        return view('theme::pages.kontak', [
            'kontak' => $this->situs->desa()['kontak'],
            'peta' => Profil::petaAman($profil->peta_url) ? $profil->peta_url : null,
            'bisa_kirim' => filled(setting('general.identity.email')),
            'aksi' => Url::to('kontak.kirim'),
        ]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        // Honeypot: people never fill the hidden "situs_web" field.
        if (trim((string) $request->input('situs_web', '')) !== '') {
            return back()->with('status', __('desa::desa.kontak.terkirim'));
        }
        $t = fn (string $k) => __('desa::desa.kontak.'.$k);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'subjek' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'min:10', 'max:5000'],
        ], [], ['nama' => $t('nama'), 'email' => $t('email'), 'subjek' => $t('subjek'), 'pesan' => $t('pesan')]);

        $tujuan = (string) setting('general.identity.email', '');
        if ($tujuan === '') {
            return back()->withInput()->withErrors(['pesan' => $t('belum_siap')]);
        }
        try {
            Mail::to($tujuan)->send(new PesanKontak($data['nama'], $data['email'], $data['subjek'], $data['pesan']));
        } catch (\Throwable $e) {
            Log::warning('Contact form mail failed: '.$e->getMessage());

            return back()->withInput()->withErrors(['pesan' => $t('gagal').' '.__('dk::ui.error.support', ['email' => config('dk.support.email')])]);
        }

        return back()->with('status', $t('terkirim'));
    }
}
