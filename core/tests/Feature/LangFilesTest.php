<?php

use Illuminate\Support\Arr;

/** Keys of core language files must match across languages (spec 06 §7). */
function langKeys(string $locale, string $file): array
{
    $flatten = function (array $lines, string $prefix = '') use (&$flatten): array {
        $keys = [];
        foreach ($lines as $key => $value) {
            $keys[] = $prefix.$key;
            if (is_array($value)) {
                array_push($keys, ...$flatten($value, $prefix.$key.'.'));
            }
        }

        return $keys;
    };

    return $flatten(require dirname(__DIR__, 2)."/lang/{$locale}/{$file}");
}

it('has the same keys in every core language', function (string $locale) {
    $files = array_map('basename', glob(dirname(__DIR__, 2).'/lang/id/*.php'));
    expect(array_map('basename', glob(dirname(__DIR__, 2)."/lang/{$locale}/*.php")))->toEqualCanonicalizing($files);

    foreach ($files as $file) {
        $reference = langKeys('id', $file);
        $keys = langKeys($locale, $file);
        expect(array_values(array_diff($reference, $keys)))->toBe([], "{$locale}/{$file} is missing keys")
            ->and(array_values(array_diff($keys, $reference)))->toBe([], "{$locale}/{$file} has extra keys");
    }
})->with(['en', 'ar']);

it('keeps placeholders in translations', function (string $locale) {
    foreach (array_map('basename', glob(dirname(__DIR__, 2).'/lang/id/*.php')) as $file) {
        $id = Arr::dot(require dirname(__DIR__, 2)."/lang/id/{$file}");
        $other = Arr::dot(require dirname(__DIR__, 2)."/lang/{$locale}/{$file}");
        foreach ($id as $key => $text) {
            preg_match_all('/:[a-z_]+/', (string) $text, $m);
            foreach ($m[0] as $placeholder) {
                expect((string) ($other[$key] ?? ''))->toContain($placeholder);
            }
        }
    }
})->with(['en', 'ar']);
