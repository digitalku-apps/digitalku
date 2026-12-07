<?php

declare(strict_types=1);

namespace App\Desa\Profil\Livewire;

use App\Desa\Profil\Models\Profil;
use App\Desa\Support\Media;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Form;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Village profile texts and geography, one page (spec 50 §4). */
class ProfilForm extends Form
{
    public function mount(string|int|null $id = null): void
    {
        abort_unless(auth()->user()?->can('desa.profil.update') ?? false, 403);
        parent::mount(Profil::query()->orderBy('id')->value('id'));
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.profil.'.$k);

        return [
            Section::make($t('section_teks'), [
                Field::editor('sambutan')->label($t('sambutan'))->help($t('sambutan_help')),
                Field::editor('sejarah')->label($t('sejarah')),
                Field::editor('visi')->label($t('visi')),
                Field::editor('misi')->label($t('misi')),
            ]),
            Section::make($t('section_geografis'), [
                Grid::make(2, [
                    Field::number('luas_wilayah')->label($t('luas_wilayah'))->help($t('luas_wilayah_help'))->rules(['nullable', 'numeric', 'min:0', 'max:9999999']),
                    Field::image('foto_kantor')->label($t('foto_kantor'))->disk(Profil::DISK, 'desa/profil')->maxSize(3072)->mediaPicker(),
                    Field::file('stempel')->label($t('stempel'))->help($t('stempel_help'))->disk(Profil::DISK_PRIVAT, 'desa/ttd')->accept(['png'])->maxSize(1024),
                ]),
                Grid::make(2, [
                    Field::text('batas_utara')->label($t('batas_utara'))->rules(['nullable', 'max:150']),
                    Field::text('batas_selatan')->label($t('batas_selatan'))->rules(['nullable', 'max:150']),
                    Field::text('batas_timur')->label($t('batas_timur'))->rules(['nullable', 'max:150']),
                    Field::text('batas_barat')->label($t('batas_barat'))->rules(['nullable', 'max:150']),
                ]),
                Field::url('peta_url')->label($t('peta_url'))->help($t('peta_url_help')),
            ]),
        ];
    }

    protected function load(string|int $id): array
    {
        return Profil::query()->findOrFail($id)->attributesToArray();
    }

    protected function save(array $data): mixed
    {
        abort_unless(auth()->user()?->can('desa.profil.update') ?? false, 403);
        if (filled($data['peta_url'] ?? null) && ! Profil::petaAman($data['peta_url'])) {
            throw ValidationException::withMessages(['data.peta_url' => __('desa::desa.profil.peta_tidak_aman')]);
        }
        $profil = Profil::data();
        if (array_key_exists('foto_kantor', $data) && $profil->foto_kantor !== $data['foto_kantor']) {
            Media::delete($profil->foto_kantor, Profil::DISK);
        }
        if (array_key_exists('stempel', $data) && filled($profil->stempel) && $profil->stempel !== $data['stempel']) {
            Storage::disk(Profil::DISK_PRIVAT)->delete((string) $profil->stempel);
        }
        $profil->fill($data)->save();
        $this->recordId = $profil->getKey();

        return $profil;
    }
}
