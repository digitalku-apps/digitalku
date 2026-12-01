<?php

declare(strict_types=1);

namespace Digitalku\Core\UI\Form;

use Digitalku\Core\UI\MediaPicker;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Livewire form builder shown as a full page. See DrawerForm for drawers.
 *
 * Subclasses define schema(), save() and, for editing, load().
 */
abstract class Form extends Component
{
    use WithFileUploads;

    /** @var array<string, mixed> */
    public array $data = [];

    /** @var array<string, mixed> temporary uploads per field */
    public array $uploads = [];

    /** Set only on the server (mount/open); the browser cannot change it. */
    #[Locked]
    public string|int|null $recordId = null;

    /** @return list<Node> */
    abstract protected function schema(): array;

    /**
     * Persist the validated values.
     *
     * @param  array<string, mixed>  $data
     */
    abstract protected function save(array $data): mixed;

    /**
     * Current values of the record being edited.
     *
     * @return array<string, mixed>
     */
    protected function load(string|int $id): array
    {
        return [];
    }

    protected function title(): ?string
    {
        return null;
    }

    protected function savedMessage(): string
    {
        return __('dk::ui.form.saved');
    }

    public function mount(string|int|null $id = null): void
    {
        $this->fillForm($id);
    }

    protected function isCreating(): bool
    {
        return $this->recordId === null;
    }

    /** Realtime validation when a field loses focus. */
    public function updated(string $property): void
    {
        if (str_starts_with($property, 'data.') || str_starts_with($property, 'uploads.')) {
            $rules = $this->rules();
            $key = collect(array_keys($rules))->first(fn ($k) => $k === $property || str_starts_with($property, $k.'.'));
            if ($key !== null) {
                $this->validateOnly($key, $rules);
            }
        }
    }

    public function submit(): mixed
    {
        $this->validate();

        $result = $this->save($this->formValues());

        $this->dispatch('dk-toast', message: $this->savedMessage(), type: 'success');
        $this->dispatch('dk-form-saved', form: static::class, id: $this->recordId);
        $this->afterSave();

        return $result;
    }

    protected function afterSave(): void
    {
        $this->uploads = [];
    }

    /** @return array<string, list<mixed>> */
    protected function rules(): array
    {
        $locales = $this->locales();
        $rules = [];

        foreach ($this->allFields() as $field) {
            if ($field->isVisible($this->data)) {
                $rules += $field->validationRules($this->isCreating(), $this->recordId, $locales);
            }
        }

        return $rules;
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        $attributes = [];

        foreach ($this->allFields() as $field) {
            $prefix = $field->isUpload() ? 'uploads.' : 'data.';
            $attributes[$prefix.$field->name] = $field->getLabel();
            if ($field->isTranslatable()) {
                foreach ($this->locales() as $locale) {
                    $attributes['data.'.$field->name.'.'.$locale] = $field->getLabel().' ('.strtoupper($locale).')';
                }
            }
        }

        return $attributes;
    }

    public function render(): View
    {
        return view('dk::livewire.form', $this->viewData());
    }

    /** @return array<string, mixed> */
    protected function viewData(): array
    {
        return [
            'schema' => $this->schema(),
            'title' => $this->title(),
            'locales' => $this->locales(),
            'formId' => 'dk-form-'.$this->getId(),
            'creating' => $this->isCreating(),
            'drawer' => null,
            'dataState' => $this->data,
            'uploadsState' => $this->uploads,
        ];
    }

    protected function fillForm(string|int|null $id): void
    {
        $this->resetValidation();
        $this->recordId = $id;
        $this->uploads = [];
        $values = $id !== null ? $this->load($id) : [];

        $data = [];
        foreach ($this->allFields() as $field) {
            $value = array_key_exists($field->name, $values) ? $values[$field->name] : null;
            $data[$field->name] = $field->hydrate($value);

            if ($field->isTranslatable()) {
                $data[$field->name] = $this->localeMap($data[$field->name]);
            }
        }

        $this->data = $data;
    }

    /** @return array<string, mixed> values passed to save() */
    protected function formValues(): array
    {
        $out = [];

        foreach ($this->allFields() as $field) {
            if (! $field->isVisible($this->data)) {
                continue;
            }

            if ($field->isUpload()) {
                $upload = $this->uploads[$field->name] ?? null;
                if ($upload instanceof UploadedFile) {
                    $out[$field->name] = $upload->store($field->getDirectory(), $field->getDisk());
                } elseif (MediaPicker::isUrl($upload) && $field->allowsMediaPicker()) {
                    $out[$field->name] = $upload; // chosen from the media library
                }

                continue;
            }

            $value = $this->data[$field->name] ?? null;

            if (! $this->isCreating() && $field->keepsEmptyOnEdit() && ($value === null || $value === '')) {
                continue;
            }

            $out[$field->name] = $field->isTranslatable()
                ? array_filter(array_map(fn ($v) => $field->dehydrate($v), (array) $value), fn ($v) => $v !== null && $v !== '')
                : $field->dehydrate($value);
        }

        return $out;
    }

    /** @return list<Field> */
    protected function allFields(): array
    {
        $fields = [];
        foreach ($this->schema() as $node) {
            array_push($fields, ...$node->fields());
        }

        return $fields;
    }

    /** @return list<string> active locales, default first */
    protected function locales(): array
    {
        $default = (string) setting('language.default.locale', config('app.locale'));
        $active = array_values(array_map('strval', (array) setting('language.default.active', [$default])));

        return array_values(array_unique([$default, ...$active]));
    }

    /** @return array<string, mixed> */
    private function localeMap(mixed $value): array
    {
        if (is_string($value)) {
            $value = [$this->locales()[0] => $value];
        }

        $map = [];
        foreach ($this->locales() as $locale) {
            $map[$locale] = Arr::get((array) $value, $locale);
        }

        return $map;
    }
}
