<?php

namespace App\Providers;

use App\Shop\Pelanggan\Http\Pelanggan;
use App\Shop\Support\Url;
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
                Pelanggan::current() !== null
                    ? ['label' => Label::from(['id' => 'Akun saya', 'en' => 'My account', 'ar' => 'حسابي'])->resolve(), 'url' => Url::to('akun'), 'active' => request()->routeIs('akun*', Locales::ROUTE_PREFIX.'akun*')]
                    : ['label' => Label::from(['id' => 'Masuk', 'en' => 'Sign in', 'ar' => 'تسجيل الدخول'])->resolve(), 'url' => Url::to('akun.masuk'), 'active' => request()->routeIs('akun.*', Locales::ROUTE_PREFIX.'akun.*')],
            ])
            ->items('footer', fn () => [
                ['label' => 'Admin', 'url' => route('dk.login')],
            ]);
    }
}
