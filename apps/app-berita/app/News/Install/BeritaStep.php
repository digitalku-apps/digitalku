<?php

declare(strict_types=1);

namespace App\News\Install;

use App\News\Situs\Portal;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Steps\Context;
use Digitalku\Modules\Installer\Steps\Step;
use Digitalku\Modules\Installer\Steps\StepField;

/** Installer step (spec 40 §14): publication identity and the frontend theme. */
class BeritaStep extends Step
{
    public const array THEMES = ['portal', 'magazine', 'minimal', 'pulse', 'harian', 'sorot', 'ledger', 'arena', 'lokal'];

    public function key(): string
    {
        return 'news_media';
    }

    public function label(): string
    {
        return __('news::news.install.label');
    }

    public function description(): ?string
    {
        return __('news::news.install.description');
    }

    public function fields(Context $context): array
    {
        $t = fn (string $k) => __('news::news.install.'.$k);

        return [
            StepField::make('tagline', 'text', $t('tagline'))->help($t('tagline_help'))->default(Portal::tagline()),
            StepField::make('alamat', 'textarea', $t('alamat'))->default(setting('general.identity.address')),
            StepField::make('telepon', 'text', $t('telepon'))->default(setting('general.identity.phone')),
            StepField::make('email', 'email', $t('email'))->help($t('email_help'))->default(setting('general.identity.email')),
            StepField::make('nama_google_news', 'text', $t('nama_google_news'))->help(__('news::news.settings.media.nama_google_news_help'))->default(setting('berita.media.nama_google_news')),
            StepField::make('theme', 'select', $t('theme'))->help($t('theme_help'))->default('portal')
                ->options(array_combine(self::THEMES, array_map(fn (string $n) => $t('theme_'.$n), self::THEMES))),
        ];
    }

    public function rules(Context $context): array
    {
        return [
            'tagline' => ['nullable', 'string', 'max:150'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'nama_google_news' => ['nullable', 'string', 'max:100'],
            'theme' => ['required', 'in:'.implode(',', self::THEMES)],
        ];
    }

    public function handle(array $input, Context $context): void
    {
        settings()->setMany([
            'berita.media.tagline' => filled($input['tagline'] ?? null) ? [Locales::default() => $input['tagline']] : null,
            'general.identity.address' => $input['alamat'] ?? null,
            'general.identity.phone' => $input['telepon'] ?? null,
            'general.identity.email' => $input['email'] ?? null,
            'berita.media.nama_google_news' => $input['nama_google_news'] ?? null,
        ]);
        $theme = app(ThemeManager::class)->activate((string) $input['theme']);
        $context->say(__('news::news.install.done', ['theme' => $theme->title->resolve(app()->getLocale())]));
    }
}
