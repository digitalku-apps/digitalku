<?php

declare(strict_types=1);

namespace App\Siakad\Situs\Livewire;

use App\Siakad\Situs\Models\Halaman;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class HalamanForm extends MasterForm
{
    protected function model(): string
    {
        return Halaman::class;
    }

    protected function permission(): string
    {
        return 'siakad.halaman';
    }

    protected function drawerName(): string
    {
        return 'siakad-halaman-form';
    }

    protected function drawerSize(): string
    {
        return 'xl';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.halaman.create' : 'siakad::siakad.halaman.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.halaman.'.$k);

        return [
            Field::text('judul')->label($t('judul'))->required()->translatable()->rules(['max:150']),
            Grid::make(3, [
                Field::text('slug')->label($t('alamat'))->help($t('alamat_help'))->columnSpan(2)
                    ->unique('sia_halaman')->rules(['nullable', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::notIn(Halaman::RESERVED)]),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:999']),
            ]),
            Field::editor('isi')->label($t('isi'))->translatable(),
            Field::image('gambar')->label($t('gambar'))->help($t('gambar_help'))->disk(Halaman::DISK, 'halaman')->maxSize(2048)->mediaPicker(),
            Grid::make(2, [
                Field::toggle('tampil_di_menu')->label($t('tampil_di_menu'))->help($t('tampil_di_menu_help'))->default(true),
                Field::toggle('terbit')->label($t('terbit'))->help($t('terbit_help'))->default(true),
            ]),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $slug = trim((string) ($data['slug'] ?? ''));
        if ($slug === '') {
            $title = is_array($data['judul'] ?? null) ? (string) (array_values(array_filter($data['judul']))[0] ?? '') : (string) ($data['judul'] ?? '');
            $data['slug'] = $this->freeSlug(Str::slug($title) ?: 'halaman', $record);
        }
        if (array_key_exists('gambar', $data) && $record instanceof Halaman) {
            $old = $record->getOriginal('gambar');
            if (is_string($old) && $old !== $data['gambar'] && ! MediaPicker::isUrl($old)) {
                Storage::disk(Halaman::DISK)->delete($old);
            }
        }
        parent::fillRecord($record, $data);
    }

    /** "profil", "profil-2", … skipping slugs other pages use. */
    private function freeSlug(string $base, Model $record): string
    {
        $base = mb_substr($base, 0, 90);
        $slug = $base;
        for ($n = 2; in_array($slug, Halaman::RESERVED, true) || Halaman::query()->where('slug', $slug)->whereKeyNot($record->getKey() ?? 0)->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }
}
