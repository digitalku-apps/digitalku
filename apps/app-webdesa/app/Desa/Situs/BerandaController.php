<?php

declare(strict_types=1);

namespace App\Desa\Situs;

use Illuminate\Contracts\View\View;

/** Public village pages; themes receive ready-made data (spec 50 §12). */
class BerandaController
{
    public function index(): View
    {
        return view('theme::pages.home', [
            'intro' => __('desa::desa.situs.welcome'),
            'tautan' => ['masuk' => route('dk.login')],
        ]);
    }
}
