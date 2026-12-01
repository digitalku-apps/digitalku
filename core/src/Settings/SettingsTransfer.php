<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Digitalku\Core\Digitalku;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use InvalidArgumentException;

/**
 * Export settings to a portable JSON payload and import them back with a preview.
 */
class SettingsTransfer
{
    public const string FORMAT = 'digitalku-settings';

    public const int VERSION = 1;

    public function __construct(
        private readonly SettingsRegistry $registry,
        private readonly SettingsStore $settings,
        private readonly ValidationFactory $validator,
    ) {}

    /**
     * @param  list<string>|null  $categories  null = all
     * @return array<string, mixed>
     */
    public function export(?array $categories = null, bool $includeSecrets = false): array
    {
        $values = [];

        foreach ($this->settings->stored() as $key => $value) {
            $field = $this->registry->field($key);
            $category = explode('.', $key, 2)[0];

            if ($field === null || ($categories !== null && ! in_array($category, $categories, true))) {
                continue;
            }

            if ($field->isSecret() && ! $includeSecrets) {
                continue;
            }

            $values[$key] = $value;
        }

        ksort($values);

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'app' => (string) config('dk.app'),
            'core' => Digitalku::version(),
            'exported_at' => now()->toIso8601String(),
            'settings' => $values,
        ];
    }

    /**
     * Compare an import payload with current values.
     *
     * @param  array<string, mixed>  $payload
     * @return list<array{key: string, label: string, old: mixed, new: mixed, status: 'changed'|'unchanged'|'invalid'|'unknown', error: string|null}>
     */
    public function preview(array $payload): array
    {
        if (($payload['format'] ?? null) !== self::FORMAT || ! is_array($payload['settings'] ?? null)) {
            throw new InvalidArgumentException('Not a Digitalku settings export.');
        }

        $rows = [];

        foreach ($payload['settings'] as $key => $value) {
            $key = (string) $key;
            $field = $this->registry->field($key);

            if ($field === null) {
                $rows[] = ['key' => $key, 'label' => $key, 'old' => null, 'new' => $value, 'status' => 'unknown', 'error' => null];

                continue;
            }

            $old = $this->settings->get($key);
            $error = $this->validate($field, $value);

            $rows[] = [
                'key' => $key,
                'label' => $field->getLabel(),
                'old' => $field->isSecret() ? null : $old,
                'new' => $field->isSecret() ? null : $value,
                'status' => $error !== null ? 'invalid' : ($old === $value ? 'unchanged' : 'changed'),
                'error' => $error,
            ];
        }

        return $rows;
    }

    /**
     * Apply the selected keys from a payload. Only valid, known keys are written.
     *
     * @param  array<string, mixed>  $payload
     * @param  list<string>|null  $keys  null = every changed key
     * @return list<string> applied keys
     */
    public function apply(array $payload, ?array $keys = null, ?int $userId = null): array
    {
        $applied = [];

        foreach ($this->preview($payload) as $row) {
            if ($row['status'] !== 'changed' || ($keys !== null && ! in_array($row['key'], $keys, true))) {
                continue;
            }

            $this->settings->set($row['key'], $payload['settings'][$row['key']], $userId);
            $applied[] = $row['key'];
        }

        return $applied;
    }

    private function validate(Field $field, mixed $value): ?string
    {
        $rules = $field->getRules();

        if ($rules === []) {
            return null;
        }

        $validator = $this->validator->make(['value' => $value], ['value' => $rules]);

        return $validator->fails() ? (string) $validator->errors()->first('value') : null;
    }
}
