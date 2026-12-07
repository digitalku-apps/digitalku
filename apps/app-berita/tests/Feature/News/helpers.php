<?php

use App\Models\User;
use App\News\Artikel\Models\Article;
use App\News\Taksonomi\Models\Category;
use Digitalku\Core\Access\PermissionRegistry;
use Illuminate\Support\Str;

/** Shared helpers for the News feature tests. */
function newsUser(string $role, array $attributes = []): User
{
    static $n = 0;
    $n++;
    app(PermissionRegistry::class)->sync();
    $user = User::create($attributes + ['name' => ucfirst($role).' '.$n, 'username' => str_replace('-', '', $role).$n, 'email' => "{$role}{$n}@x.test", 'password' => 'Secret123']);
    $user->assignRole($role);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

function helpMark(string $key): string
{
    return 'data-help="'.e(__('news::news.'.$key)).'"';
}

/** Live article in a section, published $menit minutes ago. */
function artikelTayang(string $judul, ?Category $rubrik = null, array $attributes = [], int $menit = 60): Article
{
    $rubrik ??= Category::query()->firstOrCreate(['slug' => 'nasional'], ['nama' => 'Nasional']);

    return Article::query()->create($attributes + [
        'judul' => $judul, 'slug' => Str::slug($judul), 'isi' => '<p>Isi '.$judul.'.</p>', 'ringkasan' => 'Ringkasan '.$judul,
        'category_id' => $rubrik->id, 'status' => Article::TERBIT, 'diterbitkan_at' => now()->subMinutes($menit),
    ]);
}
