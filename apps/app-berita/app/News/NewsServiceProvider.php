<?php

declare(strict_types=1);

namespace App\News;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;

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

    public function permissions(PermissionRegistry $permissions): void
    {
        $l = fn (string $k) => "news::news.permissions.{$k}";

        $permissions->group('news', $l('group'))
            ->resource('settings', ['update'], $l('settings'));

        foreach (self::ROLES as $role) {
            $permissions->role($role, "news::news.roles.{$role}");
        }

        $permissions->grant(PermissionRegistry::ADMIN, 'news.*')
            ->grant('pemimpin-redaksi', ['news.*']);
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->group('berita', 'news::news.menu.group_berita', 90)
            ->group('berita-situs', 'news::news.menu.group_situs', 100)
            ->group('berita-laporan', 'news::news.menu.group_laporan', 120);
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
                $c->number('batas_revisi')->label($l('redaksi.batas_revisi'))->help($l('redaksi.batas_revisi_help'))->default(30)->rules('required|integer|min:1|max:200');
                $c->keywords(['redaksi', 'editorial', 'artikel', 'article', 'url', 'revisi', 'revision']);
            });
    }
}
