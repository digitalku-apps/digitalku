<?php

declare(strict_types=1);

namespace App\Siakad\Support;

use Digitalku\Core\UI\Form\DrawerForm;
use Illuminate\Database\Eloquent\Model;

/**
 * Create/edit drawer for a master record. Translatable attributes
 * (spatie/laravel-translatable) are loaded and saved per locale.
 */
abstract class MasterForm extends DrawerForm
{
    /** @return class-string<Model> */
    abstract protected function model(): string;

    /** Permission prefix, e.g. "siakad.prodi" (→ .create / .update). */
    abstract protected function permission(): string;

    protected function find(string|int $id): Model
    {
        return $this->model()::query()->findOrFail($id);
    }

    protected function load(string|int $id): array
    {
        abort_unless(auth()->user()?->can($this->permission().'.update') ?? false, 403);
        $record = $this->find($id);
        $values = $record->attributesToArray();

        foreach ((array) ($record->translatable ?? []) as $attribute) {
            $values[$attribute] = method_exists($record, 'getTranslations') ? $record->getTranslations($attribute) : [];
        }

        return $values;
    }

    protected function save(array $data): mixed
    {
        $ability = $this->permission().($this->isCreating() ? '.create' : '.update');
        abort_unless(auth()->user()?->can($ability) ?? false, 403);

        $record = $this->isCreating() ? new ($this->model()) : $this->find($this->recordId ?? 0);
        $this->fillRecord($record, $data);
        $record->save();
        $this->afterPersist($record, $data);

        return $record;
    }

    /** @param  array<string, mixed>  $data */
    protected function fillRecord(Model $record, array $data): void
    {
        $record->fill(array_diff_key($data, array_flip($this->extraFields())));
    }

    /**
     * Form fields that are not model attributes (handled in afterPersist()).
     *
     * @return list<string>
     */
    protected function extraFields(): array
    {
        return [];
    }

    /** @param  array<string, mixed>  $data */
    protected function afterPersist(Model $record, array $data): void {}
}
