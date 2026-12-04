<?php

declare(strict_types=1);

namespace App\Siakad\Pmb;

use App\Siakad\Pmb\Models\Pendaftar;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Applicant files (photo, certificate) live on the private disk; only staff who may see the applicant open them. */
final class BerkasController
{
    public function __invoke(int $pendaftar, string $jenis): StreamedResponse
    {
        abort_unless(in_array('berkas_'.$jenis, Pendaftar::BERKAS, true), 404);
        $p = Pendaftar::query()->findOrFail($pendaftar); // data scope: kaprodi only their programs
        $path = $p->{'berkas_'.$jenis};
        abort_if(! is_string($path) || $path === '' || ! Storage::disk(Pendaftar::DISK)->exists($path), 404);

        return Storage::disk(Pendaftar::DISK)->response($path);
    }
}
