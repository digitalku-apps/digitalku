<?php

declare(strict_types=1);

namespace App\News\Situs;

use App\News\Halaman\Mail\PesanKontak;
use App\News\Halaman\Models\Page;
use App\News\Penulis\Models\Author;
use App\News\Support\Url;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/** Static pages and the contact page with its form (spec 40 §10). */
class HalamanController
{
    public function __construct(private readonly Portal $portal) {}

    public function halaman(string $slug): View
    {
        $p = Page::query()->terbit()->where('slug', $slug)->firstOrFail();
        page_meta()->title($p->judul)->description(Str::limit(trim(strip_tags((string) $p->isi)), 160) ?: null);

        return view('theme::pages.page', [
            'layout' => $p->layout,
            'halaman' => ['judul' => $p->judul, 'isi' => Portal::html($p->isi), 'diperbarui' => Portal::waktu($p->updated_at)],
            'redaksi' => $p->tampil_redaksi
                ? Author::query()->where('tampil_redaksi', true)->orderBy('urutan')->orderBy('nama')->get()->map(fn (Author $a) => $this->portal->penulisData($a))->all()
                : [],
        ]);
    }

    public function kontak(): View
    {
        page_meta()->title(__('news::news.kontak.title'));

        return view('theme::pages.contact', [
            'kontak' => [
                'alamat' => setting('general.identity.address') ?: null,
                'telepon' => setting('general.identity.phone') ?: null,
                'email' => setting('general.identity.email') ?: null,
            ],
            'aksi' => Url::to('kontak.kirim'),
        ]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        // Honeypot: people never fill the hidden "situs_web" field.
        if (trim((string) $request->input('situs_web', '')) !== '') {
            return back()->with('status', __('news::news.kontak.terkirim'));
        }
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150'],
            'subjek' => ['required', 'string', 'max:150'],
            'pesan' => ['required', 'string', 'min:10', 'max:5000'],
        ], [], [
            'nama' => __('news::news.kontak.nama'), 'email' => __('news::news.kontak.email'),
            'subjek' => __('news::news.kontak.subjek'), 'pesan' => __('news::news.kontak.pesan'),
        ]);

        $tujuan = (string) setting('general.identity.email', '');
        if ($tujuan === '') {
            return back()->withInput()->withErrors(['pesan' => __('news::news.kontak.belum_siap')]);
        }
        try {
            Mail::to($tujuan)->send(new PesanKontak($data['nama'], $data['email'], $data['subjek'], $data['pesan']));
        } catch (\Throwable $e) {
            Log::warning('Contact form mail failed: '.$e->getMessage());

            return back()->withInput()->withErrors(['pesan' => __('news::news.kontak.gagal').' '.__('dk::ui.error.support', ['email' => config('dk.support.email')])]);
        }

        return back()->with('status', __('news::news.kontak.terkirim'));
    }
}
