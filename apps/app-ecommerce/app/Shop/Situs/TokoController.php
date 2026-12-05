<?php

declare(strict_types=1);

namespace App\Shop\Situs;

use App\Shop\Support\Url;
use Illuminate\Contracts\View\View;

/** Public store pages; themes receive ready-made data (spec 30 §12). */
class TokoController
{
    public function beranda(): View
    {
        return view('theme::pages.home', [
            'intro' => __('shop::shop.situs.welcome'),
            'tautan' => ['masuk' => Url::to('akun.masuk'), 'akun' => Url::to('akun')],
        ]);
    }
}
