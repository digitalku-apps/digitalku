<?php

declare(strict_types=1);

namespace App\News;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Dashboard\WidgetRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Theme\HeadRegistry;
use Digitalku\Core\Theme\PageMeta;
use Digitalku\Core\Users\Profile\ProfileRegistry;
use Digitalku\Modules\Installer\InstallerRegistry;
use Digitalku\Modules\Seo\Sitemap\SitemapRegistry;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

/**
 * News portal domain (spec 40). Lives in the app, but plugs into core like a
 * module: views/lang under "news::", admin routes under /admin/news
 * (dk.news.admin.*), migrations in app/News/database.
 */
class NewsServiceProvider extends ModuleServiceProvider
{
    public const ROLES = ['pemimpin-redaksi', 'editor', 'penulis', 'kontributor', 'iklan'];

    public function name(): string
    {
        return 'news';
    }

    protected function moduleRoot(): string
    {
        return __DIR__;
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(Artikel\Redaksi::class);
        $this->app->scoped(Situs\Portal::class);
        $this->app->scoped(Iklan\Penayang::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Every public page gets the shared $portal data (name, sections, breaking news, pages); themes never query.
        View::composer(['theme::*', 'frontend.*'], fn ($view) => $view->with('portal', $this->app->make(Situs\Portal::class)->portal()));
        // SEO (module-seo): sitemap sources + Google News sitemap; large image previews for articles.
        $this->callAfterResolving(SitemapRegistry::class, fn (SitemapRegistry $sitemap) => Situs\Seo::register($sitemap));
        $this->callAfterResolving(HeadRegistry::class, fn (HeadRegistry $head) => $head->add('news.robots', fn (PageMeta $meta) => $meta->type === 'article' && ! $meta->noindex
            ? '<meta name="robots" content="max-image-preview:large">' : null, 30)
            // Read counter: a beacon after load, so it never delays the page or breaks page caching.
            ->add('news.baca', fn (PageMeta $meta) => is_string($url = $meta->extra['news.baca'] ?? null)
                ? '<script>addEventListener("load",function(){var u='.json_encode($url, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES).';navigator.sendBeacon?navigator.sendBeacon(u):fetch(u,{method:"POST",keepalive:true})})</script>' : null, 90));

        // Installer (module-installer): publication identity + theme, demo newsroom (spec 40 §14).
        $this->callAfterResolving(InstallerRegistry::class, fn (InstallerRegistry $installer) => $installer
            ->add(new Install\BeritaStep, after: 'identity')
            ->demo(Install\DemoSeeder::class));

        // Theme ad slots: <x-news::iklan posisi="sidebar" /> (spec 40 §8).
        Blade::anonymousComponentPath(__DIR__.'/resources/views/components', 'news');

        // Spam comments (with their email and IP) are removed after 30 days (spec 40 §7).
        $this->callAfterResolving(Schedule::class, fn (Schedule $schedule) => $schedule->command('model:prune', ['--model' => [Komentar\Models\Comment::class]])->dailyAt('03:10'));

        foreach ([
            'rubrik-table' => Taksonomi\Livewire\RubrikTable::class, 'rubrik-form' => Taksonomi\Livewire\RubrikForm::class,
            'tag-table' => Taksonomi\Livewire\TagTable::class, 'tag-form' => Taksonomi\Livewire\TagForm::class,
            'topik-table' => Taksonomi\Livewire\TopikTable::class, 'topik-form' => Taksonomi\Livewire\TopikForm::class,
            'penulis-table' => Penulis\Livewire\PenulisTable::class, 'penulis-form' => Penulis\Livewire\PenulisForm::class,
            'profil-penulis' => Penulis\Livewire\ProfilPenulis::class,
            'halaman-table' => Halaman\Livewire\HalamanTable::class, 'halaman-form' => Halaman\Livewire\HalamanForm::class,
            'laporan' => Laporan\Livewire\LaporanBerita::class,
            'iklan-table' => Iklan\Livewire\IklanTable::class, 'iklan-form' => Iklan\Livewire\IklanForm::class,
            'komentar-table' => Komentar\Livewire\KomentarTable::class, 'komentar-blokir-table' => Komentar\Livewire\BlokirTable::class,
            'artikel-table' => Artikel\Livewire\ArtikelTable::class, 'artikel-editor' => Artikel\Livewire\ArtikelEditor::class,
        ] as $name => $class) {
            Livewire::component('news-'.$name, $class);
        }
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $l = fn (string $k) => "news::news.permissions.{$k}";

        $crud = ['view', 'create', 'update', 'delete'];

        $permissions->group('news', $l('group'))
            ->resource('artikel', ['view', 'create', 'update', 'delete', 'semua', 'terbit', 'terbit_sendiri', 'penanda', 'export'], $l('artikel'))
            ->resource('rubrik', $crud, $l('rubrik'))
            ->resource('tag', $crud, $l('tag'))
            ->resource('topik', $crud, $l('topik'))
            ->resource('penulis', $crud, $l('penulis'))
            ->resource('profil', ['update'], $l('profil'))
            ->resource('komentar', ['view', 'moderasi', 'delete', 'blokir'], $l('komentar'))
            ->resource('halaman', $crud, $l('halaman'))
            ->resource('iklan', $crud, $l('iklan'))
            ->resource('laporan', ['view', 'iklan', 'export'], $l('laporan'))
            ->resource('settings', ['update'], $l('settings'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "news::news.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'news.*')
            ->grant('pemimpin-redaksi', ['news.*'])
            ->grant('editor', ['news.artikel.*', 'news.rubrik.view', 'news.tag.*', 'news.topik.*', 'news.penulis.view', 'news.profil.update', 'news.komentar.*'])
            ->grant('penulis', ['news.artikel.view', 'news.artikel.create', 'news.artikel.update', 'news.artikel.delete', 'news.artikel.terbit_sendiri', 'news.rubrik.view', 'news.tag.view', 'news.tag.create', 'news.topik.view', 'news.profil.update'])
            ->grant('iklan', ['news.iklan.*', 'news.laporan.iklan', 'news.laporan.export'])
            ->grant('kontributor', ['news.artikel.view', 'news.artikel.create', 'news.artikel.update', 'news.artikel.delete', 'news.rubrik.view', 'news.tag.view', 'news.topik.view', 'news.profil.update']);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('berita', 'news::news.menu.group_berita', 90)
            ->group('berita-situs', 'news::news.menu.group_situs', 100)
            ->group('berita-laporan', 'news::news.menu.group_laporan', 120);

        $items = [
            // key => [icon, route, permission, group, order]
            'artikel' => ['newspaper', 'artikel', 'news.artikel.view', 'berita', 10],
            'rubrik' => ['folder-tree', 'rubrik', 'news.rubrik.view', 'berita', 20],
            'tag' => ['tags', 'tag', 'news.tag.view', 'berita', 30],
            'topik' => ['layers', 'topik', 'news.topik.view', 'berita', 40],
            'penulis' => ['pen-line', 'penulis', 'news.penulis.view', 'berita', 50],
            'komentar' => ['message-square', 'komentar', 'news.komentar.view', 'berita', 60],
            'halaman' => ['file-text', 'halaman', 'news.halaman.view', 'berita-situs', 10],
            'iklan' => ['megaphone', 'iklan', 'news.iklan.view', 'berita-situs', 20],
            'laporan' => ['chart-column', 'laporan', ['news.laporan.view', 'news.laporan.iklan'], 'berita-laporan', 10],
        ];
        foreach ($items as $key => [$icon, $route, $permission, $group, $order]) {
            $menu->item('news-'.$key)->label("news::news.menu.{$key}")->icon($icon)
                ->route("dk.news.admin.{$route}")->can($permission)->group($group)->order($order);
        }
    }

    public function widgets(WidgetRegistry $widgets): void
    {
        $widgets->widget('news.ringkasan')->view('news::widgets.ringkasan')->width(2)->order(4)->can('news.artikel.semua');
        $widgets->widget('news.terbaca')->view('news::widgets.terbaca')->width(1)->order(5)->can('news.artikel.semua');
        $widgets->widget('news.produksi')->view('news::widgets.produksi')->width(1)->order(6)->can('news.artikel.semua');
    }

    public function notifications(NotificationRegistry $notifications): void
    {
        $notifications->type('news.artikel.review', 'news::news.artikel.notify.type_review')->group('berita');
        $notifications->type('news.artikel.kembali', 'news::news.artikel.notify.type_kembali')->group('berita');
        $notifications->type('news.artikel.terbit', 'news::news.artikel.notify.type_terbit')->group('berita');
        $notifications->type('news.komentar.menunggu', 'news::news.komentar.notify.type')->group('berita');
    }

    public function profile(ProfileRegistry $profile): void
    {
        $profile->section('news-penulis', 'news::profile.penulis', 40, fn ($user) => $user->can('news.profil.update'));
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "news::news.settings.{$k}";

        $settings->category('berita', $l('label'))->icon('newspaper')->order(15)->permission('news.settings.update')
            ->card('media', $l('media.label'), function (Card $c) use ($l) {
                $c->description($l('media.description'));
                $c->text('tagline')->label($l('media.tagline'))->translatable()->rules('nullable|string|max:150');
                $c->text('nama_google_news')->label($l('media.nama_google_news'))->help($l('media.nama_google_news_help'))->rules('nullable|string|max:100');
                $c->keywords(['berita', 'news', 'media', 'redaksi', 'tagline', 'google news']);
            })
            ->card('redaksi', $l('redaksi.label'), function (Card $c) use ($l) {
                $c->description($l('redaksi.description'));
                $c->toggle('terbit_sendiri')->label($l('redaksi.terbit_sendiri'))->help($l('redaksi.terbit_sendiri_help'))->default(false);
                $c->select('format_url')->label($l('redaksi.format_url'))->help($l('redaksi.format_url_help'))
                    ->options(['rubrik' => '/{rubrik}/{slug}', 'tanggal' => '/berita/{yyyy}/{mm}/{dd}/{slug}'])->default('rubrik')->rules('required|in:rubrik,tanggal');
                $c->number('per_halaman')->label($l('redaksi.per_halaman'))->default(12)->rules('required|integer|min:4|max:60');
                $c->toggle('tampil_dibaca')->label($l('redaksi.tampil_dibaca'))->help($l('redaksi.tampil_dibaca_help'))->default(false);
                $c->number('batas_revisi')->label($l('redaksi.batas_revisi'))->help($l('redaksi.batas_revisi_help'))->default(30)->rules('required|integer|min:1|max:200');
                $c->keywords(['redaksi', 'editorial', 'artikel', 'article', 'url', 'revisi', 'revision']);
            })
            ->card('komentar', $l('komentar.label'), function (Card $c) use ($l) {
                $c->description($l('komentar.description'));
                $c->select('mode')->label($l('komentar.mode'))->help($l('komentar.mode_help'))
                    ->options(['nonaktif' => $l('komentar.mode_nonaktif'), 'moderasi' => $l('komentar.mode_moderasi'), 'langsung' => $l('komentar.mode_langsung')])
                    ->default('moderasi')->rules('required|in:nonaktif,moderasi,langsung');
                $c->number('tutup_hari')->label($l('komentar.tutup_hari'))->help($l('komentar.tutup_hari_help'))->default(0)->rules('required|integer|min:0|max:3650');
                $c->textarea('kata_terlarang')->label($l('komentar.kata_terlarang'))->help($l('komentar.kata_terlarang_help'))->rules('nullable|string|max:5000');
                $c->keywords(['komentar', 'comment', 'moderasi', 'moderation', 'spam', 'kata terlarang']);
            })
            ->card('iklan', $l('iklan.label'), function (Card $c) use ($l) {
                $c->description($l('iklan.description'));
                $c->number('paragraf')->label($l('iklan.paragraf'))->help($l('iklan.paragraf_help'))->default(3)->rules('required|integer|min:0|max:50');
                $c->keywords(['iklan', 'ads', 'advertisement', 'paragraf', 'slot']);
            });
    }
}
