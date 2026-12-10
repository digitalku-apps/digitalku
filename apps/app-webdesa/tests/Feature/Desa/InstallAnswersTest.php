<?php

use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Installer;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

// Hosting panels pass the theme inside desa_identitas. The generic theme step runs afterwards
// and must keep that choice instead of falling back to the first theme.
function installWithTheme(string $dir, array $extra): array
{
    file_put_contents($dir.'/install.json', json_encode([
        'accept_license' => true,
        'database' => ['driver' => 'sqlite', 'database' => $dir.'/app.sqlite'],
        'admin' => ['name' => 'Admin', 'username' => 'admin', 'email' => 'admin@example.test', 'password' => 'Rahasia123'],
        'identity' => ['name' => 'Desa Uji', 'timezone' => 'Asia/Jakarta', 'primary_color' => '#15803d'],
    ] + $extra));
    Artisan::call('dk:install', ['--answers' => $dir.'/install.json', '--no-interaction' => true]);

    $output = Artisan::output();
    $report = json_decode($output, true);
    if (! is_array($report)) {
        throw new RuntimeException('dk:install did not print JSON: '.$output);
    }

    return $report;
}

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/dk-desa-install-'.uniqid();
    File::ensureDirectoryExists($this->dir);
    file_put_contents($this->dir.'/.env', "APP_NAME=Test\n");
    app()->useEnvironmentPath($this->dir);
    config(['dk-installer.assume_installed' => false]);
    @unlink(Installer::lockPath());
    Installer::resetState();
});

afterEach(function () {
    @unlink(Installer::lockPath());
    Installer::resetState();
    File::deleteDirectory($this->dir);
});

it('keeps the theme from desa_identitas when no top-level theme is given', function () {
    $report = installWithTheme($this->dir, ['desa_identitas' => ['jenis' => 'desa', 'theme' => 'modern']]);

    expect($report['status'])->toBe('ok')
        ->and(app(ThemeManager::class)->activeName())->toBe('modern');
});

it('lets an explicit top-level theme win', function () {
    $report = installWithTheme($this->dir, ['desa_identitas' => ['jenis' => 'desa', 'theme' => 'modern'], 'theme' => 'minimal']);

    expect($report['status'])->toBe('ok')
        ->and(app(ThemeManager::class)->activeName())->toBe('minimal');
});
