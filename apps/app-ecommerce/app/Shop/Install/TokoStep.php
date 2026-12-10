<?php

declare(strict_types=1);

namespace App\Shop\Install;

use Digitalku\Core\Theme\ThemeManager;
use Digitalku\Modules\Installer\Steps\Context;
use Digitalku\Modules\Installer\Steps\Step;
use Digitalku\Modules\Installer\Steps\StepField;

/**
 * Installer step (spec 30 §15): store contact details, bank accounts for manual transfer
 * and the storefront theme.
 */
class TokoStep extends Step
{
    public const array THEMES = ['classic', 'modern', 'minimal', 'atelier', 'voltage', 'pasar', 'bloom', 'nest'];

    public function key(): string
    {
        return 'shop_toko';
    }

    public function label(): string
    {
        return __('shop::shop.install.toko.label');
    }

    public function description(): ?string
    {
        return __('shop::shop.install.toko.description');
    }

    public function fields(Context $context): array
    {
        $t = fn (string $k) => __('shop::shop.install.toko.'.$k);

        return [
            StepField::make('telepon', 'text', $t('telepon'))->default(setting('general.identity.phone')),
            StepField::make('email', 'email', $t('email'))->default(setting('general.identity.email')),
            StepField::make('whatsapp', 'text', $t('whatsapp'))->help($t('whatsapp_help'))->default(setting('toko.kontak.whatsapp')),
            StepField::make('rekening', 'textarea', $t('rekening'))->help(__('shop::shop.settings.pembayaran.rekening_help'))->default(setting('toko.pembayaran.rekening')),
            StepField::make('theme', 'select', $t('theme'))->help($t('theme_help'))->default('classic')
                ->options(array_combine(self::THEMES, array_map(fn (string $n) => $t('theme_'.$n), self::THEMES))),
        ];
    }

    public function rules(Context $context): array
    {
        return [
            'telepon' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+ ()-]+$/'],
            'rekening' => ['nullable', 'string', 'max:2000'],
            'theme' => ['required', 'in:'.implode(',', self::THEMES)],
        ];
    }

    public function handle(array $input, Context $context): void
    {
        settings()->setMany([
            'general.identity.phone' => $input['telepon'] ?? null,
            'general.identity.email' => $input['email'] ?? null,
            'toko.kontak.whatsapp' => $input['whatsapp'] ?? null,
            'toko.pembayaran.rekening' => $input['rekening'] ?? null,
        ]);
        $theme = app(ThemeManager::class)->activate((string) $input['theme']);
        $context->say(__('shop::shop.install.toko.done', ['theme' => $theme->title->resolve(app()->getLocale())]));
    }
}
