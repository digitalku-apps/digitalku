<?php

declare(strict_types=1);

namespace App\Shop\Install;

use Digitalku\Modules\Installer\Steps\Context;
use Digitalku\Modules\Installer\Steps\Step;
use Digitalku\Modules\Installer\Steps\StepField;

/**
 * Installer step (spec 30 §15): the address parcels are sent from, used by courier rates
 * (module-shipping, Settings → Shipping → Origin). Optional; can be filled in later.
 */
class AsalKirimStep extends Step
{
    public const array FIELDS = ['alamat', 'provinsi', 'kota', 'kecamatan', 'kode_pos', 'telepon'];

    public function key(): string
    {
        return 'shop_asal_kirim';
    }

    public function label(): string
    {
        return __('shop::shop.install.asal.label');
    }

    public function description(): ?string
    {
        return __('shop::shop.install.asal.description');
    }

    public function optional(): bool
    {
        return true;
    }

    public function fields(Context $context): array
    {
        $f = fn (string $k) => __('shop::shop.akun.alamat.'.$k);

        return array_map(
            fn (string $k) => StepField::make($k, $k === 'alamat' ? 'textarea' : 'text', $f($k))->default(setting('shipping.origin.'.$k)),
            self::FIELDS,
        );
    }

    public function rules(Context $context): array
    {
        return [
            'alamat' => ['required', 'string', 'max:500'],
            'provinsi' => ['required', 'string', 'max:100'],
            'kota' => ['required', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'telepon' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function handle(array $input, Context $context): void
    {
        $values = [];
        foreach (self::FIELDS as $k) {
            $values['shipping.origin.'.$k] = $input[$k] ?? null;
        }
        settings()->setMany($values);
        $context->say(__('shop::shop.install.asal.done', ['kota' => $input['kota']]));
    }
}
