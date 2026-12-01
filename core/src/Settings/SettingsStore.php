<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Digitalku\Core\Audit\Audit;
use Digitalku\Core\Audit\Sensitive;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Global settings. Only values that differ from the registry default are stored;
 * resetting a setting deletes its row. All stored values are loaded once from cache.
 */
class SettingsStore
{
    public const string TABLE = 'dk_settings';

    public const string CACHE_KEY = 'dk.settings';

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    public function __construct(
        private readonly SettingsRegistry $registry,
        private readonly ConnectionResolverInterface $db,
        private readonly Cache $cache,
        private readonly StringEncrypter $encrypter,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $values = $this->stored();

        if (array_key_exists($key, $values)) {
            return $values[$key];
        }

        $field = $this->registry->field($key);

        return $field?->getDefault() ?? $default;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->stored());
    }

    /**
     * @return array<string, mixed> stored (non-default) values, decrypted
     */
    public function stored(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        if (! $this->tableExists()) {
            return $this->values = [];
        }

        /** @var array<string, array{value: string, encrypted: bool}> $raw */
        $raw = $this->cache->rememberForever(self::CACHE_KEY, fn () => $this->query()->get(['key', 'value', 'is_encrypted'])
            ->mapWithKeys(fn ($row) => [$row->key => ['value' => (string) $row->value, 'encrypted' => (bool) $row->is_encrypted]])
            ->all());

        $values = [];
        foreach ($raw as $key => $row) {
            $json = $row['encrypted'] ? $this->encrypter->decryptString($row['value']) : $row['value'];
            $values[$key] = json_decode($json, true);
        }

        return $this->values = $values;
    }

    public function set(string $key, mixed $value, ?int $userId = null): void
    {
        $field = $this->registry->field($key);
        $encrypted = $field?->isSecret() ?? false;
        $old = $this->get($key);
        $json = (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->query()->updateOrInsert(['key' => $key], [
            'value' => $encrypted ? $this->encrypter->encryptString($json) : $json,
            'is_encrypted' => $encrypted,
            'updated_by' => $userId,
            'updated_at' => now(),
            'created_at' => now(),
        ]);

        $this->flush();

        if ($old !== $value) {
            $mask = fn (mixed $v) => $encrypted && $v !== null && $v !== '' ? Sensitive::MASK : $v;
            Audit::record('settings.updated', properties: ['key' => $key], changes: ['old' => [$key => $mask($old)], 'attributes' => [$key => $mask($value)]]);
        }
    }

    /** @param array<string, mixed> $values */
    public function setMany(array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, $value, $userId);
        }
    }

    /** Back to the registry default. */
    public function forget(string $key): void
    {
        $this->query()->where('key', $key)->delete();
        $this->flush();
    }

    /** Reset every field of a card to its default. */
    public function resetCard(string $category, string $card): void
    {
        $this->query()->where('key', 'like', "{$category}.{$card}.%")->delete();
        $this->flush();
    }

    public function flush(): void
    {
        $this->cache->forget(self::CACHE_KEY);
        $this->values = null;
    }

    private function tableExists(): bool
    {
        try {
            return Schema::connection($this->db->getDefaultConnection())->hasTable(self::TABLE);
        } catch (\Throwable) {
            return false;
        }
    }

    private function query(): Builder
    {
        return $this->db->connection()->table(self::TABLE);
    }
}
