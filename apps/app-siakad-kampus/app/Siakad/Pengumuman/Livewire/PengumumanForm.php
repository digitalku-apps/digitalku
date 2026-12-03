<?php

declare(strict_types=1);

namespace App\Siakad\Pengumuman\Livewire;

use App\Siakad\Akademik\Models\Prodi;
use App\Siakad\Pengumuman\Kirim;
use App\Siakad\Pengumuman\Models\Pengumuman;
use App\Siakad\Support\MasterForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class PengumumanForm extends MasterForm
{
    protected function model(): string
    {
        return Pengumuman::class;
    }

    protected function permission(): string
    {
        return 'siakad.pengumuman';
    }

    protected function drawerName(): string
    {
        return 'siakad-pengumuman-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'siakad::siakad.pengumuman.create' : 'siakad::siakad.pengumuman.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.pengumuman.'.$k);
        $prodi = Prodi::options();
        // Staff limited to some programs must address one of them; only unrestricted staff may write to everyone.
        $allPrograms = count($prodi) === Prodi::withoutDataScope()->count();
        $prodiField = Field::select('prodi_id')->label(__('siakad::siakad.prodi.title'))->options($prodi)
            ->rules([$allPrograms ? 'nullable' : 'required', Rule::in(array_map('strval', array_keys($prodi)))]);
        $prodiField = $allPrograms ? $prodiField->placeholder($t('all_prodi'))->help($t('prodi_help')) : $prodiField->required();

        return [
            Field::text('judul')->label($t('judul'))->required()->rules(['max:200']),
            Field::textarea('isi')->label($t('isi'))->required()->rows(6)->rules(['max:5000']),
            Grid::make(3, [
                $prodiField,
                Field::number('angkatan')->label($t('angkatan'))->help($t('angkatan_help'))->rules(['nullable', 'integer', 'min:1990', 'max:2100']),
                Field::select('peran')->label($t('peran'))->placeholder($t('peran_list.semua'))
                    ->options(collect(Pengumuman::PERAN)->mapWithKeys(fn ($p) => [$p => $t('peran_list.'.$p)])->all())
                    ->rules(['nullable', Rule::in(Pengumuman::PERAN)]),
            ]),
            Grid::make(2, [
                Field::datetime('terbit_at')->label($t('terbit_at'))->required()->default(now((string) preference('general.regional.timezone', null, config('app.timezone')))->format('Y-m-d\TH:i'))->help($t('terbit_help'))->rules(['date']),
                Field::date('berakhir')->label($t('berakhir'))->help($t('berakhir_help'))->rules(['nullable', 'date', function (string $attribute, mixed $value, \Closure $fail) {
                    $terbit = (string) ($this->data['terbit_at'] ?? '');
                    if (is_string($value) && $value !== '' && $terbit !== '' && $value < substr($terbit, 0, 10)) {
                        $fail(__('siakad::siakad.pengumuman.berakhir_before'));
                    }
                }]),
            ]),
            Field::toggle('publik')->label($t('publik'))->help($t('publik_help'))->default(false),
            Grid::make(2, [
                Field::image('gambar')->label($t('gambar'))->help($t('gambar_help'))->disk(Pengumuman::DISK_GAMBAR, 'pengumuman')->maxSize(2048),
                Field::file('lampiran')->label($t('lampiran'))->help($t('lampiran_help'))->disk(Pengumuman::DISK_LAMPIRAN, 'pengumuman')->maxSize(10240)->mediaPicker(false)
                    ->accept(['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'jpg', 'jpeg', 'png', 'zip']),
            ]),
            ...$this->removeToggles(),
        ];
    }

    /** @return list<Field> "remove picture/attachment" switches, only when the record has one */
    private function removeToggles(): array
    {
        $record = $this->recordId !== null ? Pengumuman::query()->find($this->recordId) : null;
        $toggles = [];
        if ($record?->gambar) {
            $toggles[] = Field::toggle('hapus_gambar')->label(__('siakad::siakad.pengumuman.hapus_gambar'))->default(false);
        }
        if ($record?->punyaLampiran()) {
            $toggles[] = Field::toggle('hapus_lampiran')->label(__('siakad::siakad.pengumuman.hapus_lampiran', ['name' => $record->namaLampiran()]))->default(false);
        }

        return $toggles === [] ? [] : [Grid::make(2, $toggles)];
    }

    protected function extraFields(): array
    {
        return ['hapus_gambar', 'hapus_lampiran'];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        foreach (['prodi_id', 'angkatan', 'peran', 'berakhir'] as $key) {
            $data[$key] = isset($data[$key]) && $data[$key] !== '' ? $data[$key] : null;
        }
        if ($record instanceof Pengumuman) {
            $this->gantiBerkas($record, $data);
        }
        parent::fillRecord($record, $data);
        if (! $record->exists) {
            $record->forceFill(['user_id' => auth()->id()]);
        }
    }

    /**
     * A new upload replaces the old file; a "remove" switch clears it.
     *
     * @param  array<string, mixed>  $data
     */
    private function gantiBerkas(Pengumuman $record, array &$data): void
    {
        foreach (['gambar' => Pengumuman::DISK_GAMBAR, 'lampiran' => Pengumuman::DISK_LAMPIRAN] as $key => $disk) {
            $old = $record->getOriginal($key);
            if (array_key_exists($key, $data)) {
                if ($old !== $data[$key]) {
                    $record->hapusBerkas(is_string($old) ? $old : null, $disk);
                }
                if ($key === 'lampiran') {
                    $upload = $this->uploads['lampiran'] ?? null;
                    $data['lampiran_nama'] = $upload instanceof UploadedFile ? mb_substr($upload->getClientOriginalName(), 0, 200) : null;
                }
            } elseif (! empty($data['hapus_'.$key])) {
                $record->hapusBerkas(is_string($old) ? $old : null, $disk);
                $data[$key] = null;
                if ($key === 'lampiran') {
                    $data['lampiran_nama'] = null;
                }
            }
        }
    }

    protected function afterPersist(Model $record, array $data): void
    {
        if ($record instanceof Pengumuman) {
            app(Kirim::class)->satu($record->refresh());
        }
    }
}
