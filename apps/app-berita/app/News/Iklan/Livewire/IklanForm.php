<?php

declare(strict_types=1);

namespace App\News\Iklan\Livewire;

use App\Models\User;
use App\News\Iklan\Models\Ad;
use App\News\Support\MasterForm;
use App\News\Support\Media;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;

/** Ad editor (spec 40 §8). Raw code ads can hold scripts, so only a super-admin may create, open or change them. */
class IklanForm extends MasterForm
{
    protected function model(): string
    {
        return Ad::class;
    }

    protected function permission(): string
    {
        return 'news.iklan';
    }

    protected function drawerName(): string
    {
        return 'news-iklan-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'news::news.iklan.create' : 'news::news.iklan.edit');
    }

    public static function bolehKode(): bool
    {
        $u = auth()->user();

        return $u instanceof User && $u->isSuperAdmin();
    }

    protected function load(string|int $id): array
    {
        abort_if($this->find($id)->getAttribute('tipe') === Ad::KODE && ! self::bolehKode(), 403);

        return parent::load($id);
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('news::news.iklan.'.$k);
        $tipe = [Ad::GAMBAR => $t('tipe_gambar')] + (self::bolehKode() ? [Ad::KODE => $t('tipe_kode')] : []);

        return array_values(array_filter([
            Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
            Grid::make(2, [
                Field::select('slot')->label($t('slot'))->help($t('slot_help'))->required()
                    ->options(collect(Ad::SLOT)->mapWithKeys(fn ($s) => [$s => $t('slot_'.$s)])->all())->rules(['in:'.implode(',', Ad::SLOT)]),
                Field::radio('tipe')->label($t('tipe'))->options($tipe)->default(Ad::GAMBAR)->required()->rules(['in:'.implode(',', array_keys($tipe))]),
            ]),
            Field::image('gambar')->label($t('gambar'))->help($t('gambar_help'))->disk(Ad::DISK, 'berita/iklan')->maxSize(2048)->mediaPicker()
                ->visibleWhen('tipe', Ad::GAMBAR)->required(),
            Field::image('gambar_mobile')->label($t('gambar_mobile'))->help($t('gambar_mobile_help'))->disk(Ad::DISK, 'berita/iklan')->maxSize(2048)->mediaPicker()
                ->visibleWhen('tipe', Ad::GAMBAR),
            Field::text('tautan')->label($t('tautan'))->placeholder('https://')->visibleWhen('tipe', Ad::GAMBAR)
                ->rules(['nullable', 'url:http,https', 'max:500']),
            Field::toggle('tab_baru')->label($t('tab_baru'))->default(true)->visibleWhen('tipe', Ad::GAMBAR),
            self::bolehKode()
                ? Field::code('kode')->label($t('kode'))->help($t('kode_help'))->visibleWhen('tipe', Ad::KODE)->required()->rules(['max:20000'])
                : null,
            Grid::make(2, [
                Field::datetime('mulai_at')->label($t('mulai'))->rules(['nullable', 'date']),
                Field::datetime('selesai_at')->label($t('selesai'))->rules(['nullable', 'date', 'after_or_equal:data.mulai_at']),
            ]),
            Grid::make(2, [
                Field::number('prioritas')->label($t('prioritas'))->help($t('prioritas_help'))->default(5)->required()->rules(['integer', 'min:1', 'max:10']),
                Field::toggle('aktif')->label(__('news::news.aktif'))->default(true),
            ]),
        ]));
    }

    protected function fillRecord(Model $record, array $data): void
    {
        $kode = ($data['tipe'] ?? null) === Ad::KODE || $record->getOriginal('tipe') === Ad::KODE;
        abort_if($kode && ! self::bolehKode(), 403);

        foreach (['gambar', 'gambar_mobile'] as $f) {
            if (array_key_exists($f, $data) && $record->getOriginal($f) !== $data[$f]) {
                Media::delete($record->getOriginal($f), Ad::DISK);
            }
        }
        if (($data['tipe'] ?? null) === Ad::GAMBAR) {
            $data['kode'] = null;
        }
        parent::fillRecord($record, $data);
    }
}
