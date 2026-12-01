<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Core\Settings\SettingsStore;
use Digitalku\Core\Settings\SettingsTransfer;
use Digitalku\Core\Tests\Fixtures\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function settingsUser(string $role = 'user'): User
{
    app(PermissionRegistry::class)->sync();
    $user = User::create(['name' => 'Test', 'email' => uniqid().'@example.test', 'password' => 'secret']);
    $user->assignRole($role);

    return $user;
}

describe('store', function () {
    it('returns registry defaults when nothing is stored', function () {
        expect(setting('general.identity.name'))->toBe('Digitalku')
            ->and(setting('security.password.min_length'))->toBe(8)
            ->and(setting('unknown.key.here', 'fallback'))->toBe('fallback');
    });

    it('stores only changed values and keeps their types', function () {
        settings()->set('general.identity.name', 'Universitas X');
        settings()->set('language.default.active', ['id', 'en', 'ar']);
        settings()->set('security.password.require_symbol', true);

        expect(setting('general.identity.name'))->toBe('Universitas X')
            ->and(setting('language.default.active'))->toBe(['id', 'en', 'ar'])
            ->and(setting('security.password.require_symbol'))->toBeTrue();

        $this->assertDatabaseCount('dk_settings', 3);
    });

    it('resets a value or a whole card to defaults', function () {
        settings()->set('general.identity.name', 'X');
        settings()->set('general.identity.phone', '123');
        settings()->set('general.regional.currency', 'USD');

        settings()->forget('general.identity.phone');
        expect(setting('general.identity.phone'))->toBeNull();

        settings()->resetCard('general', 'identity');
        expect(setting('general.identity.name'))->toBe('Digitalku')
            ->and(setting('general.regional.currency'))->toBe('USD');
    });

    it('encrypts secret fields at rest', function () {
        settings()->set('email.smtp.password', 'p4ssw0rd');

        $row = DB::table('dk_settings')->where('key', 'email.smtp.password')->first();

        expect($row->is_encrypted)->toBeTruthy()
            ->and($row->value)->not->toContain('p4ssw0rd')
            ->and(setting('email.smtp.password'))->toBe('p4ssw0rd');
    });

    it('serves values from cache until flushed', function () {
        settings()->set('general.identity.name', 'Cached');
        setting('general.identity.name');

        DB::table('dk_settings')->where('key', 'general.identity.name')->update(['value' => '"Changed"']);
        app()->forgetInstance(SettingsStore::class);
        expect(setting('general.identity.name'))->toBe('Cached');

        settings()->flush();
        expect(setting('general.identity.name'))->toBe('Changed');
    });
});

describe('preferences', function () {
    it('lets users override overridable settings', function () {
        $user = settingsUser();
        settings()->set('general.regional.timezone', 'Asia/Makassar');

        expect(preference('general.regional.timezone', $user))->toBe('Asia/Makassar');

        app(Preferences::class)->set($user, 'general.regional.timezone', 'Asia/Jayapura');
        expect(preference('general.regional.timezone', $user))->toBe('Asia/Jayapura');

        $this->actingAs($user);
        expect(preference('general.regional.timezone'))->toBe('Asia/Jayapura');

        app(Preferences::class)->forget($user, 'general.regional.timezone');
        expect(preference('general.regional.timezone', $user))->toBe('Asia/Makassar');
    });

    it('falls back to the global value for guests', function () {
        expect(preference('branding.colors.mode'))->toBe('system');
    });

    it('rejects overrides of non-overridable settings', function () {
        app(Preferences::class)->set(settingsUser(), 'general.identity.name', 'Nope');
    })->throws(InvalidArgumentException::class);

    it('lists the overridable fields', function () {
        expect(array_keys(app(Preferences::class)->overridableFields()))->toContain(
            'general.regional.timezone', 'general.regional.date_format', 'branding.colors.mode',
            'appearance.admin.density', 'language.default.locale',
        );
    });
});

describe('registry', function () {
    it('includes module settings and sorts categories', function () {
        $keys = array_keys(app(SettingsRegistry::class)->categories());

        expect($keys)->toBe(['general', 'branding', 'appearance', 'security', 'email', 'alpha', 'language', 'storage', 'system']);
    });

    it('filters categories by permission', function () {
        $registry = app(SettingsRegistry::class);

        expect($registry->categories(settingsUser('user'), filter: true))->toBe([])
            ->and(array_keys($registry->categories(settingsUser('admin'), filter: true)))
            ->toBe(['general', 'branding', 'appearance', 'security', 'email', 'alpha', 'language']);
    });

    it('searches labels in every given locale, keywords and field names', function () {
        $registry = app(SettingsRegistry::class);
        $admin = settingsUser('super-admin');

        $paths = fn (string $q) => array_map(fn ($r) => $r['category'].'.'.$r['card'].'.'.($r['field'] ?? '*'), $registry->search($q, ['id', 'en'], $admin));

        expect($paths('zona waktu'))->toBe(['general.regional.timezone'])
            ->and($paths('time zone'))->toBe(['general.regional.timezone'])
            ->and($paths('gateway'))->toBe(['alpha.api.*'])
            ->and($paths('smtp'))->toContain('email.smtp.*')
            ->and($registry->search('zona waktu', ['id'], settingsUser('user')))->toBe([]);
    });
});

describe('transfer', function () {
    beforeEach(function () {
        settings()->set('general.identity.name', 'Universitas X');
        settings()->set('email.smtp.password', 'secret-pass');
        settings()->set('alpha.api.token', 'abcd');
    });

    it('exports without secrets by default', function () {
        $payload = app(SettingsTransfer::class)->export();

        expect($payload['format'])->toBe('digitalku-settings')
            ->and($payload['settings'])->toBe(['general.identity.name' => 'Universitas X']);

        expect(app(SettingsTransfer::class)->export(includeSecrets: true)['settings'])
            ->toHaveKeys(['email.smtp.password', 'alpha.api.token']);

        expect(app(SettingsTransfer::class)->export(['alpha'], true)['settings'])->toBe(['alpha.api.token' => 'abcd']);
    });

    it('previews changes with validation', function () {
        $rows = collect(app(SettingsTransfer::class)->preview([
            'format' => 'digitalku-settings',
            'settings' => [
                'general.identity.name' => 'Universitas X',
                'general.regional.currency' => 'USD',
                'security.password.min_length' => 2,
                'removed.module.key' => 1,
            ],
        ]))->keyBy('key');

        expect($rows['general.identity.name']['status'])->toBe('unchanged')
            ->and($rows['general.regional.currency']['status'])->toBe('changed')
            ->and($rows['security.password.min_length']['status'])->toBe('invalid')
            ->and($rows['security.password.min_length']['error'])->not->toBeNull()
            ->and($rows['removed.module.key']['status'])->toBe('unknown');
    });

    it('applies only valid changed keys, optionally a selection', function () {
        $payload = ['format' => 'digitalku-settings', 'settings' => [
            'general.regional.currency' => 'USD',
            'general.identity.phone' => '021',
            'security.password.min_length' => 2,
        ]];

        expect(app(SettingsTransfer::class)->apply($payload, ['general.regional.currency']))->toBe(['general.regional.currency'])
            ->and(setting('general.identity.phone'))->toBeNull()
            ->and(app(SettingsTransfer::class)->apply($payload))->toBe(['general.identity.phone'])
            ->and(setting('security.password.min_length'))->toBe(8);
    });

    it('rejects payloads that are not settings exports', function () {
        app(SettingsTransfer::class)->preview(['foo' => 'bar']);
    })->throws(InvalidArgumentException::class);
});

describe('commands', function () {
    it('gets and sets values with validation', function () {
        $this->artisan('dk:settings:set', ['key' => 'general.identity.name', 'value' => 'Kampus Y'])->assertSuccessful();
        $this->artisan('dk:settings:get', ['key' => 'general.identity.name'])->expectsOutput('"Kampus Y"')->assertSuccessful();
        $this->artisan('dk:settings:set', ['key' => 'security.password.min_length', 'value' => '2'])->assertFailed();
        $this->artisan('dk:settings:set', ['key' => 'nope.nope.nope', 'value' => '1'])->assertFailed();
        $this->artisan('dk:settings:set', ['key' => 'general.identity.name', 'value' => 'x', '--reset' => true])->assertSuccessful();

        expect(setting('general.identity.name'))->toBe('Digitalku');
    });

    it('exports and imports files', function () {
        $file = tempnam(sys_get_temp_dir(), 'dk');
        settings()->set('general.identity.name', 'Export Me');
        $this->artisan('dk:settings:export', ['file' => $file])->assertSuccessful();

        settings()->forget('general.identity.name');
        $this->artisan('dk:settings:import', ['file' => $file, '--force' => true])->assertSuccessful();

        expect(setting('general.identity.name'))->toBe('Export Me');
        unlink($file);
    });
});
