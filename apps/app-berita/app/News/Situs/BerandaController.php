<?php

declare(strict_types=1);

namespace App\News\Situs;

use Illuminate\Contracts\View\View;

/** Public news pages; themes receive ready-made data (spec 40 §11). */
class BerandaController
{
    public function index(): View
    {
        return view('theme::pages.home', [
            'intro' => __('news::news.situs.welcome'),
            'tautan' => ['masuk' => route('dk.login')],
        ]);
    }
}
