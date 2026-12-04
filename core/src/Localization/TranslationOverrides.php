<?php

declare(strict_types=1);

namespace Digitalku\Core\Localization;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Database\ConnectionResolverInterface;
use Illuminate\Database\Query\Builder;
use Throwable;

/**
 * Texts changed on the Translations page. Stored in dk_translations, so
 * the original lang files are never modified and updates do not overwrite
 * them. Cached per locale.
 */
class TranslationOverrides
{
    public const string TABLE = 'dk_translations';

    /** @var array<string, array<string, array<string, array<string, string>>>> locale → namespace → group → key → value */
    private array $loaded = [];

    public function __construct(
        private readonly ConnectionResolverInterface $db,
        private readonly Cache $cache,
    ) {}

    /** @return array<string, string> key (dotted) → value */
    public function group(string $locale, string $namespace, string $group): array
    {
        return $this->forLocale($locale)[$namespace][$group] ?? [];
    }

    /** @return array<string, array<string, array<string, string>>> */
    public function forLocale(string $locale): array
    {
        if (isset($this->loaded[$locale])) {
            return $this->loaded[$locale];
        }

        try {
            $map = $this->cache->rememberForever(self::cacheKey($locale), fn () => $this->fromDatabase($locale));
        } catch (Throwable) {
            $map = $this->fromDatabase($locale); // cache store not ready yet (fresh install)
        }

        return $this->loaded[$locale] = $map;
    }

    /** @return array<string, array<string, array<string, string>>> */
    private function fromDatabase(string $locale): array
    {
        $map = [];
        try {
            foreach ($this->query()->where('locale', $locale)->get(['namespace', 'group', 'key', 'value']) as $row) {
                $map[(string) $row->namespace][(string) $row->group][(string) $row->key] = (string) $row->value;
            }
        } catch (Throwable) {
            return []; // not installed yet
        }

        return $map;
    }

    /** Set an override, or remove it with null (back to the file text). */
    public function set(string $locale, string $namespace, string $group, string $key, ?string $value): void
    {
        $where = ['locale' => $locale, 'namespace' => $namespace, 'group' => $group, 'key' => $key];

        if ($value === null) {
            $this->query()->where($where)->delete();
        } else {
            $this->query()->updateOrInsert($where, ['value' => $value, 'updated_at' => now(), 'created_at' => now()]);
        }

        $this->forget($locale);
    }

    public function forget(?string $locale = null): void
    {
        if ($locale === null) {
            foreach (array_keys(Locales::all()) as $code) {
                $this->cache->forget(self::cacheKey($code));
            }
            $this->loaded = [];

            return;
        }

        $this->cache->forget(self::cacheKey($locale));
        unset($this->loaded[$locale]);

        // Loaded groups are memoised by the translator; start fresh.
        if (app()->resolved('translator')) {
            app('translator')->setLoaded([]);
        }
    }

    private static function cacheKey(string $locale): string
    {
        return 'dk.translations.'.$locale;
    }

    private function query(): Builder
    {
        return $this->db->connection()->table(self::TABLE);
    }
}
