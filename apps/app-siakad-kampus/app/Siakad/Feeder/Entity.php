<?php

declare(strict_types=1);

namespace App\Siakad\Feeder;

use App\Siakad\Akademik\Models\Semester;
use Digitalku\Modules\Feeder\Contracts\FeederEntity;
use Digitalku\Modules\Feeder\FeederContext;
use Digitalku\Modules\Feeder\MappingException;

/**
 * Shared helpers for the Siakad → Neo Feeder mappings (spec 20 §14).
 * Term-bound data (classes, lecturers, participants, grades) uses the active term.
 */
abstract class Entity implements FeederEntity
{
    public function label(): string
    {
        return __('siakad::siakad.feeder.entities.'.$this->key());
    }

    protected function semester(): ?Semester
    {
        return Semester::active();
    }

    /** id_perguruan_tinggi of this campus (GetProfilPT), once per run. */
    protected function idPt(FeederContext $context): string
    {
        return (string) $context->memo('id_pt', function () use ($context) {
            $row = $context->get('GetProfilPT')[0] ?? null;

            return is_array($row) ? (string) ($row['id_perguruan_tinggi'] ?? '') : FeederContext::DRY;
        });
    }

    /** @param  array<string, mixed>  $values  field label → value; throws when any is empty */
    protected function required(array $values): void
    {
        $missing = array_keys(array_filter($values, fn ($v) => $v === null || $v === ''));
        if ($missing !== []) {
            throw new MappingException(__('siakad::siakad.feeder.err.missing', ['fields' => implode(', ', $missing)]));
        }
    }

    /**
     * First "data" value of an insert answer, e.g. id_mahasiswa.
     *
     * @param  array<mixed>  $data
     */
    protected function idFrom(array $data, string $field, FeederContext $context): string
    {
        $id = $data[$field] ?? (is_array($data[0] ?? null) ? ($data[0][$field] ?? null) : null);

        return is_string($id) && $id !== '' ? $id : ($context->dryRun ? FeederContext::DRY : throw new MappingException(__('siakad::siakad.feeder.err.no_id', ['field' => $field])));
    }

    protected static function quote(string $value): string
    {
        return str_replace("'", "''", $value);
    }
}
