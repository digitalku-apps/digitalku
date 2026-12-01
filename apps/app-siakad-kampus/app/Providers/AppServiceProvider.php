<?php

namespace App\Providers;

use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Support\Label;
use Digitalku\Core\Theme\FrontMenu;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Frontend menu locations for themes (CMS module will manage the items later).
        $this->app->make(FrontMenu::class)
            ->location('header', ['id' => 'Menu utama', 'en' => 'Main menu'])
            ->location('footer', ['id' => 'Menu bawah', 'en' => 'Footer menu'])
            ->items('header', fn () => [
                ['label' => Label::from(['id' => 'Beranda', 'en' => 'Home', 'ar' => 'الرئيسية'])->resolve(), 'url' => Locales::url(app()->getLocale())],
            ])
            ->items('footer', fn () => [
                ['label' => 'Admin', 'url' => route('dk.login')],
            ]);

        // Default layouts per page type.
        $this->app->make(ThemeManager::class)->pageLayout('pmb', 'landing');
    }
}
