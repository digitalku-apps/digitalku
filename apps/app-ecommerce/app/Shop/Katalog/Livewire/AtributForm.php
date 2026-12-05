<?php

declare(strict_types=1);

namespace App\Shop\Katalog\Livewire;

use App\Shop\Katalog\Models\Attribute;
use App\Shop\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Attribute with its values (one per line); values in use by variants cannot be removed. */
class AtributForm extends MasterForm
{
    protected function model(): string
    {
        return Attribute::class;
    }

    protected function permission(): string
    {
        return 'shop.atribut';
    }

    protected function drawerName(): string
    {
        return 'shop-atribut-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'shop::shop.atribut.create' : 'shop::shop.atribut.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shop::shop.atribut.'.$k);

        return [
            Field::text('nama')->label($t('nama'))->required()->translatable()->rules(['max:60']),
            Field::text('kode')->label($t('kode'))->help($t('kode_help'))->unique('shop_attributes')->rules(['nullable', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::textarea('nilai')->label($t('nilai'))->help($t('nilai_help'))->required()->rows(6)->rules(['max:5000']),
            Field::number('urutan')->label(__('shop::shop.kategori.urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
        ];
    }

    protected function extraFields(): array
    {
        return ['nilai'];
    }

    protected function load(string|int $id): array
    {
        $values = parent::load($id);
        $values['nilai'] = Attribute::query()->findOrFail($id)->values()->pluck('nilai')->implode("\n");

        return $values;
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['kode'] ?? '')) === '') {
            $name = is_array($data['nama'] ?? null) ? (string) (array_values(array_filter($data['nama']))[0] ?? '') : (string) ($data['nama'] ?? '');
            $base = Str::slug($name) ?: 'atribut';
            $kode = $base;
            for ($n = 2; Attribute::query()->where('kode', $kode)->whereKeyNot($record->getKey() ?? 0)->exists(); $n++) {
                $kode = $base.'-'.$n;
            }
            $data['kode'] = $kode;
        }
        parent::fillRecord($record, $data);
    }

    protected function afterPersist(Model $record, array $data): void
    {
        /** @var Attribute $record */
        $wanted = collect(preg_split('/\R/', (string) ($data['nilai'] ?? '')) ?: [])
            ->map(fn ($v) => mb_substr(trim((string) $v), 0, 80))->filter()->unique(fn ($v) => mb_strtolower($v))->values();
        $current = $record->values()->get();
        foreach ($current as $value) {
            if ($wanted->contains(fn ($w) => mb_strtolower($w) === mb_strtolower($value->nilai))) {
                continue;
            }
            if ($value->newQuery()->getConnection()->table('shop_variant_values')->where('attribute_value_id', $value->id)->exists()) {
                throw ValidationException::withMessages(['data.nilai' => __('shop::shop.atribut.err.in_use', ['nilai' => $value->nilai])]);
            }
            $value->delete();
        }
        foreach ($wanted as $i => $nilai) {
            $existing = $current->first(fn ($v) => mb_strtolower($v->nilai) === mb_strtolower($nilai));
            $existing !== null
                ? $existing->forceFill(['nilai' => $nilai, 'urutan' => $i])->save()
                : $record->values()->create(['nilai' => $nilai, 'urutan' => $i]);
        }
    }
}
