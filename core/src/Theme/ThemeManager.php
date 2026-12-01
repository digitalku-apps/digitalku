<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsStore;
use Digitalku\Core\Support\Label;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Factory as ViewFactory;
use Throwable;

/**
 * Active frontend theme: discovery, activation, per-session preview, the
 * "theme::" view namespace (with the app's own views as fallback), options,
 * layouts and asset URLs.
 */
class ThemeManager
{
    public const SETTING = 'appearance.theme.active';

    public const PREVIEW_SESSION = 'dk.theme.preview';

    public const NAMESPACE = 'theme';

    /** @var array<string, Theme|ThemeException>|null */
    private ?array $themes = null;

    /** @var array<string, list<string>> */
    private array $errors = [];

    /** @var array<string, string> page type → default layout */
    private array $pageLayouts = [];

    private ?Theme $current = null;

    /** Set when <x-dk::credit /> rendered in this request (theme footer slot). */
    public bool $creditRendered = false;

    private bool $resolved = false;

    public function __construct(
        private readonly Application $app,
        private readonly ThemeDiscovery $discovery,
        private readonly ThemeValidator $validator,
        private readonly Filesystem $files,
    ) {}

    /** @return array<string, Theme|ThemeException> every theme folder found (broken ones as exceptions) */
    public function all(): array
    {
        return $this->themes ??= $this->discovery->discover();
    }

    /** @return array<string, Theme> themes made for this app (or for any app) */
    public function available(): array
    {
        $app = (string) config('dk.app');

        return array_filter($this->all(), fn ($t) => $t instanceof Theme && ($t->app === null || $t->app === $app));
    }

    public function find(string $name): ?Theme
    {
        $theme = $this->all()[$name] ?? null;

        return $theme instanceof Theme ? $theme : null;
    }

    /** @return list<string> */
    public function errors(Theme $theme): array
    {
        return $this->errors[$theme->name] ??= $this->validator->validate($theme);
    }

    public function isValid(Theme $theme): bool
    {
        return $this->errors($theme) === [];
    }

    /** Theme the public sees (stored setting), if it still exists. */
    public function activeName(): ?string
    {
        $name = $this->store()->stored()[self::SETTING] ?? null;

        return is_string($name) && $this->find($name) !== null ? $name : null;
    }

    /** Theme for this request: the admin's preview if any, else the active one. */
    public function current(): ?Theme
    {
        if (! $this->resolved) {
            $this->resolved = true;
            $name = $this->previewName() ?? $this->activeName();
            $this->current = $name !== null ? $this->find($name) : null;
        }

        return $this->current;
    }

    public function previewName(): ?string
    {
        if (! $this->app->bound('session') || ! $this->app['session']->isStarted()) {
            return null;
        }

        $name = $this->app['session']->get(self::PREVIEW_SESSION);
        if (! is_string($name) || ! $this->canManage() || ($theme = $this->find($name)) === null || ! $this->isValid($theme)) {
            return null;
        }

        return $name;
    }

    public function isPreviewing(): bool
    {
        return $this->previewName() !== null && $this->previewName() !== $this->activeName();
    }

    public function canManage(): bool
    {
        $user = $this->app['auth']->user();

        return $user !== null && Gate::forUser($user)->allows('core.settings.appearance');
    }

    public function activate(string $name, ?int $userId = null): Theme
    {
        $theme = $this->find($name) ?? throw new ThemeException(__('dk::theme.errors.missing', ['theme' => $name]));
        if (($errors = $this->errors($theme)) !== []) {
            throw new ThemeException(implode(' ', $errors));
        }

        $old = $this->activeName();
        $this->store()->set(self::SETTING, $theme->name, $userId);
        $this->publish($theme);
        Audit::record('theme.activated', properties: ['old' => $old, 'new' => $theme->name, 'version' => $theme->version], causer: $userId);
        $this->refresh();

        return $theme;
    }

    public function startPreview(string $name): Theme
    {
        $theme = $this->find($name) ?? throw new ThemeException(__('dk::theme.errors.missing', ['theme' => $name]));
        if (($errors = $this->errors($theme)) !== []) {
            throw new ThemeException(implode(' ', $errors));
        }

        $this->app['session']->put(self::PREVIEW_SESSION, $theme->name);
        $this->refresh();

        return $theme;
    }

    public function stopPreview(): void
    {
        $this->app['session']->forget(self::PREVIEW_SESSION);
        $this->refresh();
    }

    /** Point "theme::" at the current theme, then the app's fallback views. */
    public function apply(): void
    {
        $paths = [];
        if (($theme = $this->current()) !== null && is_dir($theme->viewPath())) {
            $paths[] = $theme->viewPath();
        }
        $paths[] = (string) config('dk.themes.fallback', $this->app->resourcePath('views/frontend'));

        /** @var ViewFactory $view */
        $view = $this->app['view'];
        $view->replaceNamespace(self::NAMESPACE, $paths);
        $view->getFinder()->flush(); // forget views resolved for the previous theme
    }

    /** Whether the current theme (or the app fallback) has this view. */
    public function hasView(string $name): bool
    {
        /** @var ViewFactory $view */
        $view = $this->app['view'];

        return $view->exists(self::NAMESPACE.'::'.$name);
    }

    public function refresh(): void
    {
        $this->resolved = false;
        $this->current = null;
        $this->creditRendered = false;
        $this->apply();
    }

    /** Option value of the current theme (stored per theme, default from theme.json). */
    public function option(string $key, mixed $default = null): mixed
    {
        $theme = $this->current();
        if ($theme === null) {
            return $default;
        }

        $stored = $this->store()->stored();
        $settingKey = 'appearance.'.$theme->optionsCard().'.'.$key;

        return array_key_exists($settingKey, $stored) ? $stored[$settingKey] : ($theme->options[$key]['default'] ?? $default);
    }

    /** Default layout for a page type, set by the app (e.g. pmb → landing). */
    public function pageLayout(string $type, string $layout): self
    {
        $this->pageLayouts[$type] = $layout;

        return $this;
    }

    /**
     * Layout view for a page: the requested layout if the theme has it, else
     * the page type default, else "default".
     */
    public function layout(?string $requested = null, ?string $type = null): string
    {
        $theme = $this->current();
        $candidates = array_filter([$requested, $type !== null ? ($this->pageLayouts[$type] ?? null) : null]);

        foreach ($candidates as $layout) {
            if ($theme !== null && $theme->hasLayout($layout)) {
                return self::NAMESPACE.'::layouts.'.$layout;
            }
        }

        return self::NAMESPACE.'::layouts.default';
    }

    /** URL of a file in the current theme's assets/ folder. */
    public function asset(string $path): string
    {
        $theme = $this->current();
        $path = ltrim($path, '/');
        if ($theme === null) {
            return asset($path);
        }

        $published = $this->publicPath($theme);
        if (is_file($published.'/.version') && trim((string) file_get_contents($published.'/.version')) === $theme->version) {
            return asset('themes/'.$theme->name.'/'.$path).'?v='.$theme->version;
        }

        return route('dk.theme.asset', ['theme' => $theme->name, 'path' => $path]).'?v='.$theme->version;
    }

    /**
     * Copy assets to public/themes/{name} so the web server serves them
     * directly. Falls back to the asset route when public/ is not writable.
     */
    public function publish(Theme $theme): bool
    {
        if (! is_dir($theme->assetPath())) {
            return false;
        }

        try {
            $target = $this->publicPath($theme);
            $this->files->deleteDirectory($target);
            $this->files->copyDirectory($theme->assetPath(), $target);
            $this->files->put($target.'/.version', $theme->version);

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    /** Settings → Appearance → "Theme options" card for the active theme. */
    public function registerSettings(SettingsRegistry $settings): void
    {
        $name = $this->activeName();
        $theme = $name !== null ? $this->find($name) : null;
        if ($theme === null || $theme->options === []) {
            return;
        }

        $label = [];
        foreach (array_unique([...Locales::active(), (string) config('app.fallback_locale', 'en')]) as $locale) {
            $label[$locale] = (string) __('dk::theme.options_card', ['theme' => $theme->title->resolve($locale)], $locale);
        }

        $settings->category('appearance', 'dk::settings.appearance.label')
            ->card($theme->optionsCard(), $label, function (Card $card) use ($theme) {
                foreach ($theme->options as $key => $option) {
                    if (! in_array($option['type'] ?? null, ThemeValidator::OPTION_TYPES, true) || preg_match('/^[a-z][a-z0-9_]*$/', $key) !== 1) {
                        continue;
                    }
                    $field = $card->field($key, (string) $option['type'])
                        ->label($this->labelValue($option['label'] ?? $key))
                        ->default($option['default'] ?? null);
                    if (isset($option['help'])) {
                        $field->help($this->labelValue($option['help']));
                    }
                    if (isset($option['options']) && is_array($option['options'])) {
                        $choices = $option['options'];
                        $field->options(fn () => array_is_list($choices)
                            ? array_combine(array_map('strval', $choices), array_map('strval', $choices))
                            : array_map(fn ($label) => Label::from($this->labelValue($label))->resolve(), $choices));
                    }
                }
            });
        $card = $settings->getCategory('appearance')?->getCard($theme->optionsCard());
        $card?->keywords(['theme', 'tema']);
    }

    public function publicPath(Theme $theme): string
    {
        return $this->app->publicPath('themes/'.$theme->name);
    }

    /** @return string|array<string, string> */
    private function labelValue(mixed $value): string|array
    {
        return is_array($value) ? array_map('strval', $value) : (string) $value;
    }

    private function store(): SettingsStore
    {
        return $this->app->make(SettingsStore::class);
    }
}
