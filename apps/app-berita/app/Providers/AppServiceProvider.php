<?php

namespace App\Providers;

use Digitalku\Core\Theme\FrontMenu;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Frontend menu locations for themes.
        $this->app->make(FrontMenu::class)
            ->location('header', ['id' => 'Menu utama', 'en' => 'Main menu'])
            ->location('footer', ['id' => 'Menu bawah', 'en' => 'Footer menu'])
            // Header: themes already show Home + the sections; extra links added here appear after them.
            ->items('header', fn () => [])
            ->items('footer', fn () => [
                ['label' => 'Admin', 'url' => route('dk.login')],
            ]);
    }
}
