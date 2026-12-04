<?php

declare(strict_types=1);

namespace App\Siakad\Wisuda\Livewire;

use App\Siakad\Wisuda\Models\Periode;
use App\Siakad\Wisuda\Models\Peserta;
use App\Siakad\Wisuda\Wisuda;
use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Yudisium of a period: decree number and date for every approved participant in scope; they become graduates. */
class YudisiumForm extends DrawerForm
{
    private int $lulus = 0;

    protected function drawerName(): string
    {
        return 'siakad-wisuda-yudisium';
    }

    protected function title(): ?string
    {
        return __('siakad::siakad.wisuda.yudisium');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('siakad::siakad.wisuda.'.$k);
        $periode = Periode::options();
        $siap = Peserta::query()->where('status', Peserta::DISETUJUI)->whereNull('tanggal_yudisium')
            ->selectRaw('periode_id, count(*) as n')->groupBy('periode_id')->pluck('n', 'periode_id');

        return [
            Field::select('periode_id')->label($t('periode'))->required()->help($t('yudisium_help'))
                ->options(collect($periode)->mapWithKeys(fn ($nama, $id) => [$id => $nama.' ('.$t('ready_count').': '.(int) ($siap[$id] ?? 0).')'])->all())
                ->rules([Rule::in(array_keys($periode))]),
            Field::text('nomor_sk')->label($t('nomor_sk'))->required()->rules(['max:80']),
            Field::date('tanggal')->label($t('tanggal_yudisium'))->required()->default(now()->toDateString())->rules(['date']),
        ];
    }

    protected function load(string|int $id): array
    {
        return [];
    }

    protected function save(array $data): mixed
    {
        abort_unless(auth()->user()?->can('siakad.wisuda.update') ?? false, 403);
        $periode = Periode::query()->findOrFail((int) $data['periode_id']);
        $this->lulus = app(Wisuda::class)->yudisium($periode, (string) $data['nomor_sk'], Carbon::parse((string) $data['tanggal']));
        $this->dispatch('siakad-wisuda-changed');

        return $periode;
    }

    protected function savedMessage(): string
    {
        return __('siakad::siakad.wisuda.yudisium_done', ['count' => $this->lulus]);
    }
}
