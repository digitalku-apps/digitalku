<?php

declare(strict_types=1);

namespace App\Desa\Kabar\Livewire;

use App\Desa\Kabar\Akses;
use App\Desa\Kabar\Models\Kabar;
use App\Desa\Kabar\Models\Kategori;
use App\Desa\Support\MasterForm;
use App\Desa\Support\Media;
use App\Desa\Support\Slug;
use App\Models\User;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Create/edit a news item; writers edit only their own and publish only when allowed (spec 50 §5). */
class KabarForm extends MasterForm
{
    protected function model(): string
    {
        return Kabar::class;
    }

    protected function permission(): string
    {
        return 'desa.kabar';
    }

    protected function drawerName(): string
    {
        return 'desa-kabar-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.kabar.create' : 'desa::desa.kabar.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.kabar.'.$k);
        $terbit = Akses::bolehTerbit($this->user());

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_kabar')->rules(['nullable', 'max:220', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
            Field::select('kategori_id')->label($t('kategori'))->options(fn () => Kategori::options())->rules(['nullable', 'integer', 'exists:desa_kabar_kategori,id']),
            Field::textarea('ringkasan')->label($t('ringkasan'))->help($t('ringkasan_help'))->rows(2)->rules(['nullable', 'max:300']),
            Field::editor('isi')->label($t('isi')),
            Field::image('gambar')->label($t('gambar'))->disk(Kabar::DISK, 'desa/kabar')->maxSize(3072)->mediaPicker(),
            Field::text('gambar_keterangan')->label($t('gambar_keterangan'))->rules(['nullable', 'max:255']),
            Grid::make(2, [
                Field::select('status')->label($t('status'))->required()->default(Kabar::DRAF)
                    // Writers who may not publish only get "draft" (plus "published" when the item already is).
                    ->options(fn () => $terbit || ($this->data['status'] ?? null) === Kabar::TERBIT
                        ? [Kabar::DRAF => $t('status_draf'), Kabar::TERBIT => $t('status_terbit')] : [Kabar::DRAF => $t('status_draf')])
                    ->rules(['in:'.Kabar::DRAF.','.Kabar::TERBIT])
                    ->help($terbit ? '' : $t('status_help_penulis')),
                Field::datetime('diterbitkan_at')->label($t('diterbitkan_at'))->help($t('diterbitkan_at_help'))->visibleWhen('status', Kabar::TERBIT)->rules(['nullable', 'date']),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        $kabar = Kabar::query()->findOrFail($id);
        abort_unless(Akses::bolehUbah($this->user(), $kabar), 403);

        return parent::load($id);
    }

    protected function fillRecord(Model $record, array $data): void
    {
        /** @var Kabar $record */
        if ($record->exists) {
            abort_unless(Akses::bolehUbah($this->user(), $record), 403);
        } else {
            $record->penulis_id = $this->user()?->getKey();
        }
        // Without the right to publish, the item stays a draft (a published item edited by its writer stays as it is).
        if (! Akses::bolehTerbit($this->user()) && ($data['status'] ?? null) === Kabar::TERBIT && $record->status !== Kabar::TERBIT) {
            $data['status'] = Kabar::DRAF;
        }
        if (($data['status'] ?? null) === Kabar::TERBIT) {
            $data['diterbitkan_at'] ??= $record->diterbitkan_at ?? now();
        } else {
            $data['diterbitkan_at'] = null;
        }
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(Kabar::class, (string) ($data['judul'] ?? ''), $record->getKey(), 'kabar', 200);
        }
        if (blank($data['ringkasan'] ?? null) && filled($data['isi'] ?? null)) {
            $data['ringkasan'] = Str::limit(trim(html_entity_decode(strip_tags((string) $data['isi']))), 200);
        }
        if (array_key_exists('gambar', $data) && $record->getOriginal('gambar') !== $data['gambar']) {
            Media::delete($record->getOriginal('gambar'), Kabar::DISK);
        }
        parent::fillRecord($record, $data);
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }
}
