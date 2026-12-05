<?php

declare(strict_types=1);

namespace App\Shop\Stok\Livewire;

use App\Shop\Katalog\Models\Variant;
use App\Shop\Stok\Models\StockMovement;
use App\Shop\Stok\Stok;
use App\Shop\Stok\StokException;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Stock in / out / count for one variant; each save writes a movement. */
class StokForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'shop-stok-form';
    }

    public function open(array $params = []): void
    {
        if (! isset($params['id'])) {
            return;
        }
        parent::open($params);
    }

    protected function title(): ?string
    {
        $variant = $this->variant();

        return __('shop::shop.stok.ubah').($variant !== null ? ': '.$variant->fullName() : '');
    }

    protected function load(string|int $id): array
    {
        abort_unless(auth()->user()?->can('shop.stok.update') ?? false, 403);
        $variant = Variant::query()->findOrFail($id);

        return ['jenis' => StockMovement::MASUK, 'stok_sekarang' => (string) $variant->stok];
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.stok.'.$k);

        return [
            Field::text('stok_sekarang')->label($t('stok_sekarang'))->disabled(),
            Field::radio('jenis')->label($t('jenis'))->required()->default(StockMovement::MASUK)
                ->options(collect(StockMovement::MANUAL)->mapWithKeys(fn ($j) => [$j => $t('jenis_'.$j)])->all())
                ->help($t('jenis_help'))->rules([Rule::in(StockMovement::MANUAL)]),
            Field::number('jumlah')->label($t('jumlah'))->required()->rules(['integer', 'min:1', 'max:10000000'])->visibleWhen('jenis', [StockMovement::MASUK, StockMovement::KELUAR]),
            Field::number('fisik')->label($t('fisik'))->help($t('fisik_help'))->required()->rules(['integer', 'min:0', 'max:10000000'])->visibleWhen('jenis', StockMovement::PENYESUAIAN),
            Field::text('catatan')->label($t('catatan'))->rules(['nullable', 'max:255']),
        ];
    }

    protected function save(array $data): mixed
    {
        abort_unless(auth()->user()?->can('shop.stok.update') ?? false, 403);
        $variant = $this->variant();
        abort_if($variant === null, 404);
        $stok = app(Stok::class);
        $catatan = ($data['catatan'] ?? '') !== '' ? (string) $data['catatan'] : null;

        try {
            return match ($data['jenis']) {
                StockMovement::MASUK => $stok->ubah($variant, (int) $data['jumlah'], StockMovement::MASUK, $catatan),
                StockMovement::KELUAR => $stok->ubah($variant, -(int) $data['jumlah'], StockMovement::KELUAR, $catatan),
                default => $stok->setFisik($variant, (int) $data['fisik'], $catatan),
            };
        } catch (StokException $e) {
            throw ValidationException::withMessages([($data['jenis'] === StockMovement::PENYESUAIAN ? 'data.fisik' : 'data.jumlah') => $e->getMessage()]);
        }
    }

    protected function savedMessage(): string
    {
        return __('shop::shop.stok.saved');
    }

    private function variant(): ?Variant
    {
        return $this->recordId !== null ? Variant::query()->with(['product', 'values'])->find($this->recordId) : null;
    }
}
