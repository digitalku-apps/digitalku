<?php

declare(strict_types=1);

namespace App\Desa\Surat\Livewire;

use App\Desa\Support\MasterForm;
use App\Desa\Support\Slug;
use App\Desa\Surat\Models\JenisSurat;
use App\Desa\Surat\Templat;
use Digitalku\Core\Support\HtmlSanitizer;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Grid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class JenisSuratForm extends MasterForm
{
    protected function model(): string
    {
        return JenisSurat::class;
    }

    protected function permission(): string
    {
        return 'desa.surat-jenis';
    }

    protected function drawerName(): string
    {
        return 'desa-surat-jenis-form';
    }

    protected function drawerSize(): string
    {
        return 'lg';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'desa::desa.surat-jenis.create' : 'desa::desa.surat-jenis.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('desa::desa.surat-jenis.'.$k);
        $placeholder = implode(' ', array_map(fn ($p) => '{'.$p.'}', Templat::placeholder()));

        return [
            Grid::make(2, [
                Field::text('nama')->label($t('nama'))->required()->rules(['max:150']),
                Field::text('kode')->label($t('kode'))->help($t('kode_help'))->required()->rules(['max:30', 'regex:/^[A-Za-z0-9.\-]+$/']),
            ]),
            Field::editor('templat')->label($t('templat'))->help(__('desa::desa.surat-jenis.templat_help', ['placeholder' => $placeholder])),
            (new Field('isian', 'isian'))->label($t('isian'))->help($t('isian_help'))->component('desa::form.isian')->rules(['nullable', 'array', 'max:20']),
            Field::textarea('syarat')->label($t('syarat'))->help($t('syarat_help'))->rows(3)->rules(['nullable', 'max:2000']),
            Grid::make(2, [
                Field::toggle('online')->label($t('online'))->help($t('online_help'))->default(true),
                Field::toggle('perlu_ttd')->label($t('perlu_ttd'))->help($t('perlu_ttd_help'))->default(false),
                Field::toggle('aktif')->label(__('desa::desa.aktif'))->default(true),
                Field::number('urutan')->label($t('urutan'))->default(0)->rules(['integer', 'min:0', 'max:9999']),
            ]),
            Field::text('slug')->label($t('slug'))->help(__('desa::desa.slug_help'))->unique('desa_surat_jenis')->rules(['nullable', 'max:170', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/']),
        ];
    }

    protected function fillRecord(Model $record, array $data): void
    {
        if (trim((string) ($data['slug'] ?? '')) === '') {
            $data['slug'] = Slug::unique(JenisSurat::class, (string) ($data['nama'] ?? ''), $record->getKey(), 'surat', 150);
        }
        $data['kode'] = Str::upper(trim((string) ($data['kode'] ?? '')));
        $data['templat'] = filled($data['templat'] ?? null) ? HtmlSanitizer::clean((string) $data['templat']) : null;
        $data['isian'] = $this->isian($data['isian'] ?? []);
        parent::fillRecord($record, $data);
    }

    /**
     * Rows {kunci, label, tipe, wajib}: keys made safe and unique, standard placeholders not shadowed.
     *
     * @return list<array{kunci: string, label: string, tipe: string, wajib: bool}>|null
     */
    private function isian(mixed $rows): ?array
    {
        $out = [];
        foreach ((array) $rows as $i => $r) {
            if (! is_array($r) || trim((string) ($r['label'] ?? '')) === '') {
                continue;
            }
            $kunci = Str::slug((string) (($r['kunci'] ?? '') ?: $r['label']), '_');
            if ($kunci === '' || in_array($kunci, Templat::placeholder(), true) || isset($out[$kunci])) {
                throw ValidationException::withMessages(['data.isian' => __('desa::desa.surat-jenis.isian_kunci_salah', ['kunci' => $kunci ?: '#'.($i + 1)])]);
            }
            $out[$kunci] = ['kunci' => $kunci, 'label' => mb_substr(trim((string) $r['label']), 0, 100),
                'tipe' => in_array($r['tipe'] ?? '', JenisSurat::TIPE_ISIAN, true) ? $r['tipe'] : 'text', 'wajib' => (bool) ($r['wajib'] ?? false)];
        }

        return $out !== [] ? array_values($out) : null;
    }
}
