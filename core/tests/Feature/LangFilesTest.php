<?php

use Illuminate\Support\Arr;
use Illuminate\Translation\FileLoader;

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

it('translates every Laravel message with the same placeholders', function (string $locale) {
    $framework = dirname((new ReflectionClass(FileLoader::class))->getFileName()).'/lang/en';
    foreach (['validation', 'auth', 'pagination', 'passwords'] as $file) {
        $en = Arr::dot(require "{$framework}/{$file}.php");
        $ours = Arr::dot(require dirname(__DIR__, 2)."/lang/laravel/{$locale}/{$file}.php");
        $en = array_filter($en, 'is_string');
        unset($en['custom.attribute-name.rule-name']);
        expect(array_values(array_diff(array_keys($en), array_keys($ours))))->toBe([], "{$locale}/{$file} is missing keys");
        foreach ($en as $key => $text) {
            preg_match_all('/:[a-z_]+/', (string) $text, $a);
            preg_match_all('/:[a-z_]+/', (string) ($ours[$key] ?? ''), $b);
            expect(array_unique($b[0]))->toEqualCanonicalizing(array_unique($a[0]), "{$locale}/{$file}.{$key}");
        }
    }
})->with(['id', 'ar']);

it('shows validation messages in the user language and lets the app override them', function () {
    expect(__('validation.required', ['attribute' => 'Email'], 'id'))->toBe('Email wajib diisi.')
        ->and(__('validation.required', ['attribute' => 'Email'], 'en'))->toBe('The Email field is required.')
        ->and(__('auth.failed', [], 'ar'))->toBe('بيانات الدخول غير صحيحة.');

    $dir = lang_path('id');
    File::ensureDirectoryExists($dir);
    File::put("{$dir}/validation.php", "<?php return ['required' => ':attribute harus ada (app).'];");
    app()->forgetInstance('translation.loader');
    app()->forgetInstance('translator');

    try {
        expect(__('validation.required', ['attribute' => 'Email'], 'id'))->toBe('Email harus ada (app).')
            ->and(__('validation.email', ['attribute' => 'Email'], 'id'))->toBe('Email harus alamat email yang valid.');
    } finally {
        File::delete("{$dir}/validation.php");
    }
});
