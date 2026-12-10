<?php

use App\News\Artikel\Models\Article;
use App\News\Iklan\Models\Ad;
use App\News\Install\BeritaStep;
use App\News\Install\DemoSeeder;
use App\News\Komentar\Models\Comment;
use App\News\Penulis\Models\Author;
use App\News\Situs\Portal;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Demo\Demo;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Installer\Steps\Context;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('adds the publication step right after the identity step, and the demo seeder', function () {
    $registry = app(InstallerRegistry::class);
    $keys = array_values(array_map(fn ($s) => $s->key(), $registry->steps()));

    expect(array_search('news_media', $keys, true))->toBe(array_search('identity', $keys, true) + 1)
        ->and($registry->seeders())->toContain(DemoSeeder::class);
});

it('saves the publication details and activates the chosen theme', function () {
    $context = new Context;
    (new BeritaStep)->handle(['tagline' => 'Tepercaya sejak 2026', 'alamat' => 'Jl. Merdeka 1', 'telepon' => '021-123', 'email' => 'redaksi@x.test', 'nama_google_news' => 'Kabar', 'theme' => 'magazine'], $context);

    expect(Portal::tagline())->toBe('Tepercaya sejak 2026')
        ->and(setting('general.identity.address'))->toBe('Jl. Merdeka 1')
        ->and(setting('general.identity.email'))->toBe('redaksi@x.test')
        ->and(setting('berita.media.nama_google_news'))->toBe('Kabar')
        ->and(app(ThemeManager::class)->current()?->name)->toBe('magazine')
        ->and((new BeritaStep)->rules($context)['theme'])->toContain('in:portal,magazine,minimal,pulse,harian,sorot,ledger,arena,lokal');

    (new BeritaStep)->handle(['tagline' => null, 'theme' => 'portal'], $context);
    expect(Portal::tagline())->toBeNull();
});

it('creates a silent demo newsroom and removes it completely, pictures included', function () {
    Storage::fake('public');
    Notification::fake();
    $mine = artikelTayang('Berita Saya');

    app(Demo::class)->recording(fn () => (new DemoSeeder)->setContainer(app())->__invoke());

    expect(Article::query()->count())->toBe(31)
        ->and(Article::query()->where('headline', true)->exists())->toBeTrue()
        ->and(Article::query()->where('tipe', Article::FOTO)->exists())->toBeTrue()
        ->and(Author::query()->count())->toBe(3)
        ->and(Comment::query()->exists())->toBeTrue()
        ->and(Ad::query()->count())->toBe(2)
        ->and(DB::table('news_article_views')->exists())->toBeTrue();
    Storage::disk('public')->assertExists(Article::query()->whereKeyNot($mine->id)->first()->gambar);
    Notification::assertNothingSent();
    $this->get('/')->assertOk()->assertSee('data-home-headline', false);

    app(Demo::class)->remove();

    expect(Article::withTrashed()->pluck('id')->all())->toBe([$mine->id])
        ->and(Category::query()->pluck('slug')->all())->toBe(['nasional'])
        ->and(Topic::query()->count())->toBe(0)
        ->and(Author::query()->count())->toBe(0)
        ->and(Comment::query()->count())->toBe(0)
        ->and(Ad::query()->count())->toBe(0)
        ->and(DB::table('news_article_views')->count())->toBe(0)
        ->and(Storage::disk('public')->allFiles('berita'))->toBe([]);
});
