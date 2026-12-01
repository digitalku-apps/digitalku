<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

/**
 * Sensitive values are never written to the audit log, only the fact that
 * they changed (spec 09 §2).
 */
final class Sensitive
{
    public const string MASK = '••••••';

    /** Key fragments treated as sensitive (plus dk.audit.sensitive from config). */
    private const array PATTERNS = ['password', 'secret', 'token', 'recovery_codes', 'api_key', 'private_key'];

    public static function is(string $key): bool
    {
        $key = strtolower($key);
        $patterns = [...self::PATTERNS, ...array_map('strval', (array) config('dk.audit.sensitive', []))];

        foreach ($patterns as $pattern) {
            if ($pattern !== '' && str_contains($key, strtolower($pattern))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Replace sensitive values (recursively by key) with a mask; null stays null
     * so "set" and "cleared" remain visible.
     *
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    public static function mask(array $values): array
    {
        foreach ($values as $key => $value) {
            if (is_string($key) && self::is($key)) {
                $values[$key] = $value === null || $value === '' ? $value : self::MASK;
            } elseif (is_array($value)) {
                $values[$key] = self::mask($value);
            }
        }

        return $values;
    }
}
