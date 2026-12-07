<?php

namespace App\Providers;

use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Support\Label;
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
            ->items('header', fn () => [
                ['label' => Label::from(['id' => 'Beranda', 'en' => 'Home', 'ar' => 'الرئيسية'])->resolve(), 'url' => route('home'), 'active' => request()->routeIs('home', Locales::ROUTE_PREFIX.'home')],
            ])
            ->items('footer', fn () => [
                ['label' => 'Admin', 'url' => route('dk.login')],
            ]);
    }
}
