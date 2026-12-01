<?php

declare(strict_types=1);

namespace Digitalku\Core\Branding;

use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Settings\SettingsStore;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Turns branding settings into CSS custom properties rendered inline in <head>.
 * No asset rebuild is needed when colors or fonts change.
 */
class BrandStyles
{
    public const array STATUS_DEFAULTS = [
        'success' => '#52c41a',
        'warning' => '#faad14',
        'danger' => '#ff4d4f',
        'info' => '#13c2c2',
    ];

    public function __construct(
        private readonly SettingsStore $settings,
        private readonly Cache $cache,
    ) {}

    /** @return array<string, string> base color per role */
    public function colors(): array
    {
        $primary = $this->hex('branding.colors.primary') ?? '#1677ff';

        return [
            'primary' => $primary,
            'secondary' => $this->hex('branding.colors.secondary') ?? Palette::deriveSecondary($primary),
            'accent' => $this->hex('branding.colors.accent') ?? Palette::deriveAccent($primary),
            ...self::STATUS_DEFAULTS,
        ];
    }

    /** @return array{heading: string, body: string} */
    public function fonts(): array
    {
        return [
            'heading' => (string) ($this->settings->get('branding.fonts.heading') ?: 'Public Sans'),
            'body' => (string) ($this->settings->get('branding.fonts.body') ?: 'Public Sans'),
        ];
    }

    /** Google Fonts stylesheet URL for the configured fonts. */
    public function fontUrl(): string
    {
        $families = array_unique([...array_values($this->fonts()), ...array_filter([Locales::font()])]);
        $query = implode('&', array_map(
            fn (string $family) => 'family='.str_replace(' ', '+', $family).':wght@400;500;600;700',
            $families,
        ));

        return "https://fonts.googleapis.com/css2?{$query}&display=swap";
    }

    public function css(): string
    {
        $colors = $this->colors();
        $fonts = $this->fonts();
        $script = Locales::font(); // e.g. an Arabic font first for "ar", Latin fallback after
        $key = 'dk.brand-css.'.md5((string) json_encode([$colors, $fonts, $script]));

        return $this->cache->rememberForever($key, function () use ($colors, $fonts, $script) {
            $vars = [];

            foreach ($colors as $role => $hex) {
                foreach (Palette::generate($hex) as $shade => $value) {
                    $vars[] = "--dk-{$role}-{$shade}:{$value}";
                }
                $vars[] = "--dk-{$role}-fg:".Palette::foreground($hex);
            }

            foreach (Palette::neutral($colors['primary']) as $shade => $value) {
                $vars[] = "--dk-gray-{$shade}:{$value}";
            }

            $fallback = 'ui-sans-serif,system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",Arial,sans-serif';
            $first = $script !== null ? "\"{$script}\"," : '';
            $vars[] = "--dk-font-heading:{$first}\"{$fonts['heading']}\",{$fallback}";
            $vars[] = "--dk-font-body:{$first}\"{$fonts['body']}\",{$fallback}";

            return ':root{'.implode(';', $vars).'}';
        });
    }

    private function hex(string $key): ?string
    {
        $value = $this->settings->get($key);

        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) ? strtolower($value) : null;
    }
}
