<?php

namespace App\Providers;

use App\Siakad\Pmb\Models\Gelombang;
use App\Siakad\Situs\Publik;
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
        // Frontend menu locations for themes: home, the website pages marked "in menu", announcements, contact.
        $this->app->make(FrontMenu::class)
            ->location('header', ['id' => 'Menu utama', 'en' => 'Main menu'])
            ->location('footer', ['id' => 'Menu bawah', 'en' => 'Footer menu'])
            ->items('header', fn () => [
                ['label' => Label::from(['id' => 'Beranda', 'en' => 'Home', 'ar' => 'الرئيسية'])->resolve(), 'url' => Publik::url('home'), 'active' => request()->routeIs('home', Locales::ROUTE_PREFIX.'home')],
                ...array_map(fn (array $h) => ['label' => $h['judul'], 'url' => $h['url'], 'active' => $h['aktif']], Publik::halamanMenu()),
                ['label' => __('siakad::siakad.situs.announcements'), 'url' => Publik::url('situs.pengumuman'), 'active' => request()->routeIs('situs.pengumuman*', Locales::ROUTE_PREFIX.'situs.pengumuman*')],
                ...(Gelombang::terbuka() !== null ? [['label' => __('siakad::siakad.pmb.menu_public'), 'url' => Publik::url('situs.pmb'), 'active' => request()->routeIs('situs.pmb*', Locales::ROUTE_PREFIX.'situs.pmb*')]] : []),
                ['label' => __('siakad::siakad.situs.contact'), 'url' => Publik::url('situs.kontak'), 'active' => request()->routeIs('situs.kontak', Locales::ROUTE_PREFIX.'situs.kontak')],
            ])
            ->items('footer', fn () => [
                ['label' => 'Admin', 'url' => route('dk.login')],
            ]);

        // Default layouts per page type.
        $this->app->make(ThemeManager::class)->pageLayout('pmb', 'landing');
    }
}
