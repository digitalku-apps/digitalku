<?php

declare(strict_types=1);

namespace Digitalku\Core\Users;

use DateTimeZone;
use Digitalku\Core\Auth\Impersonation;
use Digitalku\Core\Localization\Locales;
use Digitalku\Core\Settings\Field as SettingField;
use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Core\UI\Form\Form;
use Digitalku\Core\UI\Form\Grid;
use Digitalku\Core\UI\Form\Section;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/**
 * Profile of the signed-in user: personal data, photo and preferences
 * (every setting marked userOverridable(); empty = follow the system default).
 */
class ProfileForm extends Form
{
    public function mount(string|int|null $id = null): void
    {
        $this->fillForm($this->user()->getKey());
    }

    protected function title(): ?string
    {
        return null;
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('dk::users.profile.'.$k);
        $user = $this->user();

        return [
            Section::make($t('personal'), [
                Grid::make(2, [
                    Field::text('name')->label(__('dk::users.columns.name'))->required()->rules(['max:100']),
                    Field::text('username')->label(__('dk::users.columns.username'))->disabled()->help($t('username_help')),
                    tap(Field::email('email')->label(__('dk::users.columns.email'))->unique($user->getTable())->columnSpan(2),
                        fn (Field $f) => Impersonation::active() && $f->disabled()->help(__('dk::impersonate.blocked'))),
                ]),
            ]),
            Section::make($t('photo'), [
                Field::image('avatar')->label($t('photo'))->disk(Avatar::DISK, Avatar::DIRECTORY)->maxSize(1024)->help($t('photo_help')),
                ...($user->getAttribute('avatar_path') ? [Field::toggle('remove_avatar')->label($t('remove_photo'))] : []),
            ]),
            Section::make($t('preferences'), [
                Grid::make(2, $this->preferenceFields()),
            ]),
        ];
    }

    /** @return list<Field> */
    protected function preferenceFields(): array
    {
        $fields = [];

        foreach (app(Preferences::class)->overridableFields() as $key => $setting) {
            $options = $this->optionsFor($setting);
            if ($options === null) {
                continue;
            }
            $default = $options[(string) setting($key)] ?? (string) setting($key);
            $fields[] = Field::select(self::prefName($key))
                ->label($setting->getLabel())
                ->options(['' => __('dk::users.profile.system_default', ['value' => $default])] + $options)
                ->searchable(count($options) > 12);
        }

        return $fields;
    }

    /** @return array<string, string>|null */
    private function optionsFor(SettingField $setting): ?array
    {
        $options = match ($setting->type) {
            'timezone' => array_combine(DateTimeZone::listIdentifiers(), DateTimeZone::listIdentifiers()),
            'locale' => array_intersect_key(Locales::options(), array_flip(Locales::active())),
            'select', 'radio' => $setting->getOptions(),
            default => null,
        };

        if ($options === null) {
            return null;
        }

        $labels = [];
        foreach ($options as $value => $label) {
            $labels[(string) $value] = __((string) $label); // setting labels are translation keys
        }

        return $labels;
    }

    public static function prefName(string $key): string
    {
        return 'pref__'.str_replace('.', '__', $key);
    }

    protected function load(string|int $id): array
    {
        $user = $this->user();
        $values = $user->only(['name', 'username', 'email']);
        $mine = app(Preferences::class)->forUser($user);

        foreach (array_keys(app(Preferences::class)->overridableFields()) as $key) {
            $values[self::prefName($key)] = array_key_exists($key, $mine) ? (string) $mine[$key] : '';
        }

        return $values;
    }

    protected function save(array $data): mixed
    {
        $user = $this->user();
        $old = $user->getAttribute('avatar_path');

        $attributes = [
            'name' => $data['name'],
            'email' => ($data['email'] ?? '') !== '' ? $data['email'] : null,
        ];
        if (Impersonation::active()) {
            unset($attributes['email']); // spec 03 §4: no email change while impersonating
        }

        if (isset($data['avatar']) && is_string($data['avatar'])) {
            $attributes['avatar_path'] = $data['avatar'];
        } elseif ($data['remove_avatar'] ?? false) {
            $attributes['avatar_path'] = null;
        }

        $user->forceFill($attributes)->save();

        if (array_key_exists('avatar_path', $attributes) && is_string($old) && $old !== $attributes['avatar_path']) {
            Avatar::delete($old);
        }

        $preferences = app(Preferences::class);
        foreach (array_keys($preferences->overridableFields()) as $key) {
            $value = $data[self::prefName($key)] ?? '';
            $value === ''
                ? $preferences->forget($user, $key)
                : $preferences->set($user, $key, $value);
        }

        return $user;
    }

    protected function afterSave(): void
    {
        parent::afterSave();
        $this->fillForm($this->user()->getKey());
        // Theme, timezone and language apply on the next page load.
        $this->dispatch('dk-profile-saved');
    }

    /** @return Model&Authenticatable */
    private function user(): Model
    {
        $user = auth()->user();
        abort_unless($user instanceof Model, 403);

        return $user;
    }
}
