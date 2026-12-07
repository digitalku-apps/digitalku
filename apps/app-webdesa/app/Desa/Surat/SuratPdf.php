<?php

declare(strict_types=1);

namespace App\Desa\Surat;

use App\Desa\Profil\Models\Profil;
use App\Desa\Situs\Situs;
use App\Desa\Support\Url;
use App\Desa\Surat\Models\Surat;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Support\Facades\Storage;

/**
 * Letter PDF: village letterhead, filled template, place & date, signer with optional signature and stamp images
 * (private disk), and a QR code to the public authenticity check (spec 50 §10).
 */
class SuratPdf
{
    public function __construct(private Templat $templat) {}

    /** Render and store the PDF on the private disk; returns its path. */
    public function buat(Surat $surat): string
    {
        $surat->loadMissing('jenis', 'penduduk.wilayah.parent.parent');
        $path = 'desa/surat/'.$surat->tahun.'/'.$surat->id.'-'.$surat->kode.'.pdf';
        Storage::disk(Surat::DISK)->put($path, $this->render($surat));

        return $path;
    }

    public function render(Surat $surat): string
    {
        $profil = Profil::data();
        $ttd = $surat->penandatangan ?? [];

        /** @var DomPdf $pdf */
        $pdf = app('dompdf.wrapper');
        $pdf->setOptions(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans']);
        $pdf->loadView('desa::surat.pdf', [
            'surat' => $surat,
            'isi' => $this->templat->isi($surat),
            'kop' => [
                'logo' => $this->logo((string) setting('branding.logos.logo_document', '')),
                'baris' => array_values(array_filter([
                    ($k = setting('desa.profil.kabupaten')) ? __('desa::desa.surat.pdf.pemerintah', ['nama' => mb_strtoupper((string) $k)]) : null,
                    ($k = setting('desa.profil.kecamatan')) ? __('desa::desa.surat.pdf.kecamatan', ['nama' => mb_strtoupper((string) $k)]) : null,
                ])),
                'nama' => mb_strtoupper((string) setting('general.identity.name', config('app.name'))),
                'alamat' => implode(' · ', array_filter([setting('general.identity.address'), setting('general.identity.phone'), setting('desa.profil.kode_pos')])),
            ],
            'tempat_tanggal' => trim(((string) setting('general.identity.name', '')).', '.Situs::tanggal($surat->tanggal_surat ?? now(Situs::zona())), ', '),
            'ttd' => [
                'jabatan' => (string) ($ttd['jabatan'] ?? ''), 'nama' => (string) ($ttd['nama'] ?? ''), 'nip' => $ttd['nip'] ?? null,
                'gambar' => isset($ttd['tanda_tangan']) ? $this->gambarPrivat((string) $ttd['tanda_tangan']) : null,
                'stempel' => $profil->stempel !== null ? $this->gambarPrivat($profil->stempel) : null,
            ],
            'qr' => $this->qr(Url::to('surat.cek', ['kode' => $surat->kode_verifikasi])),
        ]);
        $pdf->setPaper('a4');

        return $pdf->output();
    }

    public function qr(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(160, 1), new SvgImageBackEnd)))->writeString($url);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /** Signature/stamp images kept on the private disk → data URI (PNG/JPEG only). */
    private function gambarPrivat(string $path): ?string
    {
        $disk = Storage::disk(Surat::DISK);
        if ($path === '' || str_contains($path, '..') || ! $disk->exists($path)) {
            return null;
        }
        $isi = (string) $disk->get($path);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: '';

        return in_array($mime, ['image/png', 'image/jpeg'], true) ? 'data:'.$mime.';base64,'.base64_encode($isi) : null;
    }

    /** Document logo from Settings → Branding, only when stored on this server. */
    private function logo(string $url): ?string
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        if (! str_starts_with($path, '/storage/') || str_contains($path, '..')) {
            return null;
        }
        $file = storage_path('app/public/'.substr(rawurldecode($path), strlen('/storage/')));
        $mime = is_file($file) ? (mime_content_type($file) ?: '') : '';

        return in_array($mime, ['image/png', 'image/jpeg', 'image/gif'], true) ? 'data:'.$mime.';base64,'.base64_encode((string) file_get_contents($file)) : null;
    }
}
