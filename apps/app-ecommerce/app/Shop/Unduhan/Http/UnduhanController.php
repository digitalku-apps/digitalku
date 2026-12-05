<?php

declare(strict_types=1);

namespace App\Shop\Unduhan\Http;

use App\Shop\Katalog\Models\Product;
use App\Shop\Pelanggan\Http\AkunController;
use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Unduhan\Models\Download;
use App\Shop\Unduhan\Unduhan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Digital downloads: the secret per-item link and the customer's download list. */
final class UnduhanController
{
    public function __construct(private readonly Unduhan $unduhan) {}

    /** GET /unduh/{token}: count the download, then send the private file or go to the product URL. */
    public function ambil(string $token): StreamedResponse|RedirectResponse
    {
        $d = $this->unduhan->pakai($token);
        /** @var Product $p checked by Unduhan::status() */
        $p = $d->item->product;

        if (filled($p->file_digital) && Storage::disk(Product::DIGITAL_DISK)->exists((string) $p->file_digital)) {
            $ext = pathinfo((string) $p->file_digital, PATHINFO_EXTENSION);

            return Storage::disk(Product::DIGITAL_DISK)->download((string) $p->file_digital, Str::slug($d->item->nama).($ext !== '' ? '.'.$ext : ''));
        }
        abort_if(blank($p->url_digital), 404);

        return redirect()->away((string) $p->url_digital);
    }

    public function index(): View
    {
        $c = Pelanggan::current();
        abort_if($c === null, 403);

        return view('theme::pages.account-downloads', [
            'title' => __('shop::shop.akun.menu.unduhan'),
            'menuAkun' => AkunController::menu('akun.unduhan'),
            'unduhan' => $this->unduhan->milik($c)->map(fn (Download $d) => $this->unduhan->data($d))->values()->all(),
        ]);
    }
}
