<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Orang\Models\Dosen;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\MappingException;

/** Lecturers are registered in PDDikti: matched by NIDN (GetListDosen) → id_dosen. */
class DosenEntity extends Entity
{
    public function key(): string
    {
        return 'dosen';
    }

    public function order(): int
    {
        return 30;
    }

    public function records(array $options): iterable
    {
        foreach (Dosen::withoutDataScope()->where('status', 'aktif')->orderBy('nama')->get() as $d) {
            yield new FeederRecord((string) $d->id, trim(($d->nidn ?? '-').' '.$d->namaLengkap()), FeederRecord::hash([$d->nidn]), $d);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var Dosen $d */
        $d = $record->model;
        $this->required(['NIDN' => $d->nidn]);
        $row = $context->get('GetListDosen', "nidn='".self::quote((string) $d->nidn)."'")[0] ?? null;
        if ($context->dryRun) {
            return;
        }
        $id = is_array($row) ? (string) ($row['id_dosen'] ?? '') : '';
        if ($id === '') {
            throw new MappingException(__('siakad::siakad.feeder.err.dosen_not_found', ['nidn' => (string) $d->nidn]));
        }
        $context->keep('id_dosen', $id);
        $d->forceFill(['feeder_id' => $id])->saveQuietly();
    }
}
