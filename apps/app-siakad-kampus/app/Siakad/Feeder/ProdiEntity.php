<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\Prodi;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\FeederRecord;
use Digitalku\Modules\Feeder\MappingException;

/** Programs exist in PDDikti: matched by the PDDikti code (GetProdi) → id_prodi. */
class ProdiEntity extends Entity
{
    public function key(): string
    {
        return 'prodi';
    }

    public function order(): int
    {
        return 10;
    }

    public function records(array $options): iterable
    {
        foreach (Prodi::withoutDataScope()->orderBy('kode')->get() as $p) {
            yield new FeederRecord((string) $p->id, $p->kode.' '.$p->label(), FeederRecord::hash([$p->kode]), $p);
        }
    }

    public function push(FeederRecord $record, FeederContext $context): void
    {
        /** @var Prodi $p */
        $p = $record->model;
        $this->required(['kode' => trim($p->kode)]);
        if ($context->dryRun) {
            $context->get('GetProdi');

            return;
        }
        $row = $context->get('GetProdi', "trim(kode_program_studi)='".self::quote(trim($p->kode))."'")[0] ?? null;
        $id = is_array($row) ? (string) ($row['id_prodi'] ?? '') : '';
        if ($id === '') {
            throw new MappingException(__('siakad::siakad.feeder.err.prodi_not_found', ['kode' => $p->kode]));
        }
        $context->keep('id_prodi', $id);
        $p->forceFill(['feeder_id' => $id])->saveQuietly();
    }
}
