<?php

use App\News\Artikel\Models\Article;
use App\News\Install\DemoSeeder;
use App\News\Situs\Portal;
use App\News\Taksonomi\Models\Category;
use App\News\Taksonomi\Models\Topic;
use Digitalku\Core\Theme\ThemeManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('ships valid news themes', function () {
    $themes = app(ThemeManager::class);
    foreach (['portal', 'magazine', 'minimal', 'pulse', 'harian', 'sorot', 'ledger', 'arena', 'lokal'] as $name) {
        $theme = $themes->find($name);
        expect($theme)->not->toBeNull()
            ->and($theme->app)->toBe('app-berita')
            ->and($themes->errors($theme))->toBe([]);
    }
});

it('renders every public page in every theme with the attribution footer', function (string $name) {
    Storage::fake('public');
    Notification::fake();
    (new DemoSeeder)->setContainer(app())->__invoke();
    app(ThemeManager::class)->activate($name);
    $this->app->forgetScopedInstances();

    $foto = Article::query()->where('tipe', Article::FOTO)->firstOrFail();
    $rubrik = Category::query()->whereNull('parent_id')->firstOrFail();

    $this->get('/')->assertOk()->assertSee('nw '.$name, false)->assertSee('data-home-headline', false)->assertSee('data-home-rubrik', false)
        ->assertSee('data-sidebar-populer', false)->assertSee('dk-iklan', false)->assertSee('Powered by');
    $this->get(Portal::artikelUrl($foto))->assertOk()->assertSee('data-artikel-detail="'.$foto->id.'"', false)
        ->assertSee('data-artikel-galeri', false)->assertSee('/storage/berita/artikel/', false)
        ->assertSee('data-komentar-form', false)->assertSee('data-terkait', false)->assertSee('Powered by');
    $this->get('/'.$rubrik->slug)->assertOk()->assertSee('data-artikel=', false)->assertSee($rubrik->nama);
    $this->get('/topik/'.Topic::query()->value('slug'))->assertOk()->assertSee('data-sidebar-populer', false);
    $this->get('/indeks')->assertOk()->assertSee('data-form-indeks', false);
    $this->get('/cari?q=pemerintah')->assertOk()->assertSee('data-form-cari', false);
    $this->get('/halaman/redaksi')->assertOk()->assertSee('data-redaksi', false);
    $this->get('/kontak')->assertOk()->assertSee('data-form-kontak', false)->assertSee('Powered by');
})->with(['portal', 'magazine', 'minimal', 'pulse', 'harian', 'sorot', 'ledger', 'arena', 'lokal']);
