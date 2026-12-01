<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use InvalidArgumentException;

/**
 * Per-user overrides of settings marked userOverridable().
 * Resolution: user value → global setting → registry default.
 */
class Preferences
{
    public const string TABLE = 'dk_user_settings';

    /** @var array<int|string, array<string, mixed>> */
    private array $loaded = [];

    public function __construct(
        private readonly SettingsRegistry $registry,
        private readonly SettingsStore $settings,
        private readonly ConnectionResolverInterface $db,
        private readonly AuthFactory $auth,
    ) {}

    public function get(string $key, ?Authenticatable $user = null, mixed $default = null): mixed
    {
        $user ??= $this->auth->guard()->user();
        $field = $this->registry->field($key);

        if ($user !== null && $field?->isUserOverridable()) {
            $values = $this->forUser($user);

            if (array_key_exists($key, $values)) {
                return $values[$key];
            }
        }

        return $this->settings->get($key, $default);
    }

    public function set(Authenticatable $user, string $key, mixed $value): void
    {
        $this->assertOverridable($key);

        $this->query()->updateOrInsert(
            ['user_id' => $user->getAuthIdentifier(), 'key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now(), 'created_at' => now()],
        );

        unset($this->loaded[$user->getAuthIdentifier()]);
    }

    /** Use the system default again. */
    public function forget(Authenticatable $user, string $key): void
    {
        $this->query()->where('user_id', $user->getAuthIdentifier())->where('key', $key)->delete();
        unset($this->loaded[$user->getAuthIdentifier()]);
    }

    /** @return array<string, mixed> */
    public function forUser(Authenticatable $user): array
    {
        $id = $user->getAuthIdentifier();

        return $this->loaded[$id] ??= $this->query()->where('user_id', $id)->pluck('value', 'key')
            ->map(fn ($value) => json_decode((string) $value, true))
            ->all();
    }

    /** UI state of a user (table columns, collapsed panels …), stored under "ui.{key}". */
    public function ui(Authenticatable $user, string $key, mixed $default = null): mixed
    {
        return $this->raw($user, 'ui.'.$key, $default);
    }

    public function setUi(Authenticatable $user, string $key, mixed $value): void
    {
        $this->setRaw($user, 'ui.'.$key, $value);
    }

    /** Per-user value that is not a setting (UI state, notification channels …). */
    public function raw(Authenticatable $user, string $key, mixed $default = null): mixed
    {
        return $this->forUser($user)[$key] ?? $default;
    }

    /** Store a non-setting value; null removes it. */
    public function setRaw(Authenticatable $user, string $key, mixed $value): void
    {
        if ($value === null) {
            $this->forget($user, $key);

            return;
        }

        $this->query()->updateOrInsert(
            ['user_id' => $user->getAuthIdentifier(), 'key' => $key],
            ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'updated_at' => now(), 'created_at' => now()],
        );

        unset($this->loaded[$user->getAuthIdentifier()]);
    }

    /** @return array<string, Field> */
    public function overridableFields(): array
    {
        return array_filter($this->registry->fields(), fn (Field $f) => $f->isUserOverridable());
    }

    private function assertOverridable(string $key): void
    {
        if (! $this->registry->field($key)?->isUserOverridable()) {
            throw new InvalidArgumentException("Setting [{$key}] cannot be overridden per user.");
        }
    }

    private function query(): Builder
    {
        return $this->db->connection()->table(self::TABLE);
    }
}
