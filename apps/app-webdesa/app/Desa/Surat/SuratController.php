<?php

declare(strict_types=1);

namespace App\Desa\Surat;

use App\Desa\Surat\Models\Surat;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Admin letter page and downloads of private files (PDF, attachments). */
class SuratController
{
    public function index(): View
    {
        return view('desa::admin.surat', [
            'menunggu' => Surat::query()->where('status', Surat::DIAJUKAN)->count(),
            'ttd' => Surat::query()->where('status', Surat::MENUNGGU_TTD)->count(),
        ]);
    }

    public function unduh(Surat $surat): StreamedResponse
    {
        abort_unless($surat->selesai() && Storage::disk(Surat::DISK)->exists((string) $surat->berkas), 404);

        return Storage::disk(Surat::DISK)->download((string) $surat->berkas, self::namaBerkas($surat));
    }

    public function lampiran(Surat $surat, int $index): StreamedResponse
    {
        $path = $surat->lampiran[$index] ?? null;
        abort_unless(is_string($path) && Storage::disk(Surat::DISK)->exists($path), 404);

        return Storage::disk(Surat::DISK)->response($path, 'lampiran-'.$surat->kode.'-'.($index + 1).'.'.pathinfo($path, PATHINFO_EXTENSION));
    }

    public static function namaBerkas(Surat $surat): string
    {
        return 'surat-'.Str::slug($surat->jenis->kode.'-'.$surat->kode).'.pdf';
    }
}
