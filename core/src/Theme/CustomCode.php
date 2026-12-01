<?php

declare(strict_types=1);

namespace Digitalku\Core\Theme;

use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Illuminate\Database\Eloquent\Collection;

/**
 * Custom CSS/JS for the public frontend (never the admin), Super Admin only.
 * Every save keeps a version; the last VERSIONS are kept for restoring.
 */
final class CustomCode
{
    public const VERSIONS = 10;

    public const FIELDS = ['css', 'js_head', 'js_body'];

    public const PERMISSION = 'core.settings.custom_code';

    /** Settings → Appearance → Custom code (Super Admin, password confirmation, history). */
    public static function registerSettings(SettingsRegistry $settings): void
    {
        $t = fn (string $key) => "dk::theme.custom_code.{$key}";

        $settings->category('appearance', 'dk::settings.appearance.label')
            ->card('custom_code', $t('label'), function (Card $c) use ($t) {
                $c->description($t('description'))->permission(self::PERMISSION)->confirmPassword();
                $c->toggle('enabled')->label($t('enabled'))->help($t('enabled_help'))->default(false);
                $c->code('css')->label($t('css'))->language('css')->help($t('css_help'))->rules('nullable|string|max:100000');
                $c->code('js_head')->label($t('js_head'))->language('html')->help($t('js_help'))->rules('nullable|string|max:100000');
                $c->code('js_body')->label($t('js_body'))->language('html')->help($t('js_help'))->rules('nullable|string|max:100000');
                $c->view('dk::admin.settings.custom-code-history');
                $c->keywords(['css', 'javascript', 'js', 'kode', 'code', 'analytics', 'script']);
                $c->saved(fn (array $values) => self::recordVersion($values, is_int($id = auth()->id()) ? $id : null));
            });
    }

    public static function enabled(): bool
    {
        return (bool) setting('appearance.custom_code.enabled', false);
    }

    public static function get(string $field): string
    {
        return self::enabled() ? (string) setting('appearance.custom_code.'.$field, '') : '';
    }

    /** @param array<string, mixed> $values */
    public static function recordVersion(array $values, ?int $userId = null): void
    {
        $code = array_map(fn (string $f) => (string) ($values[$f] ?? ''), array_combine(self::FIELDS, self::FIELDS));
        $last = CustomCodeVersion::query()->latest('id')->first();
        if ($last !== null && $last->only(self::FIELDS) === $code) {
            return;
        }

        CustomCodeVersion::query()->create([...$code, 'user_id' => $userId]);

        $keep = CustomCodeVersion::query()->latest('id')->limit(self::VERSIONS)->pluck('id');
        CustomCodeVersion::query()->whereNotIn('id', $keep)->delete();
    }

    /** @return Collection<int, CustomCodeVersion> */
    public static function versions(): Collection
    {
        return CustomCodeVersion::query()->latest('id')->limit(self::VERSIONS)->get();
    }

    public static function restore(CustomCodeVersion $version, ?int $userId = null): void
    {
        foreach (self::FIELDS as $field) {
            $value = (string) $version->getAttribute($field);
            $value === '' ? settings()->forget('appearance.custom_code.'.$field) : settings()->set('appearance.custom_code.'.$field, $value, $userId);
        }
        self::recordVersion($version->only(self::FIELDS), $userId);
    }

    public static function disable(?int $userId = null): void
    {
        settings()->set('appearance.custom_code.enabled', false, $userId);
    }
}
