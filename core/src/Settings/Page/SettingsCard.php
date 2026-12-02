<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings\Page;

use DateTimeZone;
use Digitalku\Core\Auth\PasswordConfirmation;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\CardAction;
use Digitalku\Core\Settings\Category;
use Digitalku\Core\Settings\Field as SettingField;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsStore;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Form;
use Digitalku\Core\UI\MediaPicker;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Throwable;

/** One settings card: its own form, validation, Save button and reset. */
class SettingsCard extends Form
{
    #[Locked]
    public string $category = '';

    #[Locked]
    public string $card = '';

    public function mount(string|int|null $id = null, string $category = '', string $card = ''): void
    {
        $this->category = $category;
        $this->card = $card;
        $this->authorizeCard();
        $this->fillForm($category.'.'.$card);
    }

    protected function schema(): array
    {
        $fields = [];
        $card = $this->definition();

        foreach ($card->fields() as $setting) {
            $fields[] = $this->toFormField($setting);
            if (in_array($setting->type, ['image', 'file'], true) && filled($this->store()->get($setting->key))) {
                $fields[] = Field::toggle('__remove_'.$setting->name)->label(__('dk::settings.page.remove_file', ['field' => $setting->getLabel()]));
            }
        }

        return $fields;
    }

    private function toFormField(SettingField $setting): Field
    {
        $options = fn () => array_map(fn ($label) => __((string) $label), $setting->getOptions());

        $field = match ($setting->type) {
            'text' => Field::text($setting->name),
            'textarea' => Field::textarea($setting->name),
            'number' => Field::number($setting->name),
            'email' => Field::email($setting->name),
            'url' => Field::url($setting->name),
            'toggle' => Field::toggle($setting->name),
            'select' => Field::select($setting->name)->options($options()),
            'radio' => Field::radio($setting->name)->options($options()),
            'multiselect' => Field::multiselect($setting->name)->options($options),
            'color' => Field::color($setting->name),
            'image' => Field::image($setting->name)->disk('public', 'settings'),
            'file' => Field::file($setting->name)->disk('public', 'settings'),
            'secret' => Field::password($setting->name)
                ->help(filled($this->store()->get($setting->key)) ? __('dk::settings.page.secret_set') : __('dk::settings.page.secret_empty')),
            'timezone' => Field::select($setting->name)->searchable()
                ->options(array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers())),
            'locale' => Field::select($setting->name)->options($setting->getOptions() !== [] ? $options() : Locales::options()),
            'currency' => Field::select($setting->name)->searchable()->options($this->currencies()),
            'json', 'key-value', 'repeater' => Field::code($setting->name)->language('json'),
            'code' => Field::code($setting->name)->language($setting->getLanguage()),
            'custom' => Field::text($setting->name)->component((string) $setting->getComponent()),
            default => Field::text($setting->name),
        };

        $field->label($setting->getLabel());
        if ($setting->type !== 'secret' && ($help = $setting->getHelp()) !== null) {
            $field->help($help);
        }
        if ($setting->isReadonly()) {
            $field->disabled();
        }
        if ($setting->isTranslatable()) {
            $field->translatable();
        }
        if (($when = $setting->getVisibleWhen()) !== null) {
            $field->visibleWhen($when['field'], $when['value']);
        }

        $rules = $this->rulesOf($setting);
        if (in_array('required', $rules, true) && $setting->type !== 'secret') {
            $field->required();
        }
        $rules = array_values(array_filter($rules, fn ($r) => ! in_array($r, ['required', 'nullable'], true)));
        if (in_array($setting->type, ['json', 'key-value', 'repeater'], true)) {
            $rules = ['json'];
        } elseif ($setting->isTranslatable()) {
            $rules = ['string', 'max:5000']; // per language; the stored map is checked by the field rules on import
        }
        if ($rules !== [] && ! in_array($setting->type, ['image', 'file'], true)) {
            $field->rules($rules);
        }

        return $field;
    }

    /** @return list<string|ValidationRule> */
    private function rulesOf(SettingField $setting): array
    {
        $rules = [];
        foreach ($setting->getRules() as $rule) {
            if (is_string($rule) && ! str_starts_with($rule, 'regex:') && str_contains($rule, '|')) {
                array_push($rules, ...explode('|', $rule));
            } else {
                $rules[] = $rule;
            }
        }

        return $rules;
    }

    protected function load(string|int $id): array
    {
        $values = [];
        foreach ($this->definition()->fields() as $setting) {
            $value = $this->store()->get($setting->key);
            $values[$setting->name] = match (true) {
                $setting->type === 'secret' => null,
                in_array($setting->type, ['json', 'key-value', 'repeater'], true) => $value === null ? '' : json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                in_array($setting->type, ['image', 'file'], true) => is_string($value) ? $value : null, // shown as the current file
                $setting->isTranslatable() => is_array($value) ? $value : (filled($value) ? [config('app.locale') => $value] : []),
                is_array($value) && $setting->type !== 'multiselect' => json_encode($value),
                default => $value,
            };
        }

        return $values;
    }

    public function submit(): mixed
    {
        $this->authorizeCard();

        if ($this->needsPassword()) {
            return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.settings', ['category' => $this->category])));
        }

        return parent::submit();
    }

    protected function save(array $data): mixed
    {
        $store = $this->store();
        $userId = auth()->id();

        foreach ($this->definition()->fields() as $setting) {
            if ($setting->isReadonly()) {
                continue;
            }

            if (in_array($setting->type, ['image', 'file'], true)) {
                if (isset($data[$setting->name]) && is_string($data[$setting->name])) {
                    $value = MediaPicker::isUrl($data[$setting->name]) ? $data[$setting->name] : Storage::disk('public')->url($data[$setting->name]);
                    $store->set($setting->key, $value, is_int($userId) ? $userId : null);
                } elseif ($data['__remove_'.$setting->name] ?? false) {
                    $store->forget($setting->key);
                }

                continue;
            }

            if (! array_key_exists($setting->name, $data)) {
                continue; // hidden by visibleWhen, or an empty secret (= keep)
            }

            $value = $data[$setting->name];
            if (in_array($setting->type, ['json', 'key-value', 'repeater'], true)) {
                $value = $value === null || $value === '' ? null : json_decode((string) $value, true);
            } elseif ($setting->type === 'number' && $value !== null && $value !== '') {
                $value = str_contains((string) $value, '.') ? (float) $value : (int) $value;
            } elseif ($value === '' || ($setting->isTranslatable() && $value === [])) {
                $value = null;
            }

            if ($value === $setting->getDefault() || ($value === null && $setting->getDefault() === null)) {
                $store->forget($setting->key);
            } else {
                $store->set($setting->key, $value, is_int($userId) ? $userId : null);
            }
        }

        return null;
    }

    protected function afterSave(): void
    {
        parent::afterSave();
        $values = [];
        foreach ($this->definition()->fields() as $setting) {
            $values[$setting->name] = $this->store()->get($setting->key);
        }
        $this->definition()->fireSaved($values);
        $this->fillForm($this->category.'.'.$this->card);
        $this->dispatch('dk-settings-saved', category: $this->category, card: $this->card);
    }

    /** Values changed elsewhere (import). */
    #[On('dk-settings-reload')]
    public function reload(): void
    {
        $this->fillForm($this->category.'.'.$this->card);
    }

    public function resetToDefault(): mixed
    {
        $this->authorizeCard();
        if ($this->needsPassword()) {
            return $this->redirect(PasswordConfirmation::redirectUrl(route('dk.admin.settings', ['category' => $this->category])));
        }

        $this->store()->resetCard($this->category, $this->card);
        $this->fillForm($this->category.'.'.$this->card);
        $this->dispatch('dk-toast', message: __('dk::settings.page.reset_done'), type: 'success');

        return null;
    }

    public function runAction(string $name): void
    {
        $this->authorizeCard();
        $action = $this->definition()->actions()[$name] ?? null;
        abort_if($action === null, 404);

        $handler = app($action['handler']);
        abort_unless($handler instanceof CardAction, 500);

        $values = [];
        foreach ($this->definition()->fields() as $setting) {
            $values[$setting->name] = $this->store()->get($setting->key);
        }

        try {
            $this->dispatch('dk-toast', message: $handler($values), type: 'success');
        } catch (Throwable $e) {
            $this->dispatch('dk-toast', message: $e->getMessage(), type: 'danger');
        }
    }

    protected function savedMessage(): string
    {
        return __('dk::settings.page.saved');
    }

    public function render(): View
    {
        return view('dk::admin.settings.card', [
            ...$this->viewData(),
            'cardDef' => $this->definition(),
            'categoryDef' => $this->categoryDefinition(),
        ]);
    }

    /** @return array<string, string> */
    private function currencies(): array
    {
        $codes = ['IDR', 'USD', 'EUR', 'SGD', 'MYR', 'SAR', 'AED', 'GBP', 'JPY', 'AUD', 'CNY', 'THB', 'PHP', 'BND'];

        return array_combine($codes, $codes);
    }

    private function authorizeCard(): void
    {
        abort_unless(app(SettingsRegistry::class)->canAccessCard($this->categoryDefinition(), $this->definition(), auth()->user()), 403);
    }

    private function needsPassword(): bool
    {
        return ($this->categoryDefinition()->requiresPasswordConfirmation() || $this->definition()->requiresPasswordConfirmation())
            && ! PasswordConfirmation::isRecent();
    }

    private function categoryDefinition(): Category
    {
        $category = app(SettingsRegistry::class)->getCategory($this->category);
        abort_if($category === null, 404);

        return $category;
    }

    private function definition(): Card
    {
        $card = $this->categoryDefinition()->getCard($this->card);
        abort_if($card === null, 404);

        return $card;
    }

    private function store(): SettingsStore
    {
        return app(SettingsStore::class);
    }
}
