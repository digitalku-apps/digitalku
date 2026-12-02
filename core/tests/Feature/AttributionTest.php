<?php

use Digitalku\Core\Attribution\Attribution;
use Digitalku\Core\Attribution\AttributionMissing;
use Digitalku\Core\Audit\AuditEntry;
use Digitalku\Core\Health\CoreChecks;
use Digitalku\Core\Health\Status;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withCredit = true;
    Route::middleware('web')->group(function () {
        Route::get('/page', fn () => response('<html><body><h1>Hello</h1>'.($this->withCredit ? Blade::render('<x-dk::credit />') : '').'</body></html>'));
        Route::get('/data', fn () => ['ok' => true]);
    });
});

it('recognises the credit as rendered by core', function () {
    $html = Blade::render('<x-dk::credit />');

    expect(Attribution::present($html))->toBeTrue()
        ->and(Attribution::present(str_replace('Digitalku</a>', 'Acme</a>', $html)))->toBeFalse()
        ->and(Attribution::present(str_replace('https://www.digitalku.com', 'https://example.com', $html)))->toBeFalse()
        ->and(Attribution::present('<footer>Powered by <a href="https://www.digitalku.com">Digitalku</a></footer>'))->toBeFalse();
});

it('every core layout renders the credit', function () {
    $this->get(route('dk.login'))->assertOk();
    $this->actingAs(makeSuperAdmin())->get(route('dk.admin.dashboard'))->assertOk();

    expect(Attribution::violations())->toBe([]);
    $this->get('/missing-page-xyz')->assertNotFound()->assertSee('data-dk-credit', false);
});

it('warns, then stops serving the page, then recovers', function () {
    Notification::fake();
    $admin = makeSuperAdmin();
    $this->withCredit = false;

    $this->get('/page')->assertOk()->assertSee('Hello');
    $violation = Attribution::violation('site');
    expect($violation['url'])->toBe('/page')
        ->and(AuditEntry::query()->where('event', 'attribution.missing')->count())->toBe(1);
    Notification::assertSentTo($admin, AttributionMissing::class);

    $this->get('/page')->assertOk(); // still within the grace period
    expect(CoreChecks::attribution()->status)->toBe(Status::Warning);
    $this->actingAs($admin)->get(route('dk.admin.dashboard'))->assertSee(__('dk::attribution.learn_more'));
    expect(Attribution::violation('admin'))->toBeNull(); // admin pages keep their credit

    $this->travel(Attribution::GRACE_DAYS)->days();
    $this->travel(1)->minutes();
    $this->get('/page')->assertStatus(503)->assertSee(__('dk::attribution.blocked.title'))->assertSee('data-dk-credit', false);
    $this->get('/data')->assertStatus(503);
    $this->get(route('dk.admin.dashboard'))->assertOk(); // admin can still fix it
    expect(CoreChecks::attribution()->status)->toBe(Status::Failed)
        ->and(AuditEntry::query()->where('event', 'attribution.blocked')->count())->toBe(1);

    $this->withCredit = true;
    $this->get('/page')->assertOk()->assertSee('Hello');
    expect(Attribution::violations())->toBe([])
        ->and(AuditEntry::query()->where('event', 'attribution.restored')->count())->toBe(1);
    $this->get('/data')->assertOk();
});

it('only checks full successful HTML pages', function () {
    $this->withCredit = false;
    $this->get('/data')->assertOk();
    $this->post('/page')->assertStatus(405);

    expect(Attribution::violations())->toBe([]);
});

it('maps Livewire requests to the page they came from', function () {
    $request = fn (string $uri, ?string $referer = null) => tap(Request::create($uri), fn ($r) => $referer && $r->headers->set('referer', $referer));

    expect(Attribution::area($request('/admin/users')))->toBe('admin')
        ->and(Attribution::area($request('/administrasi')))->toBe('site')
        ->and(Attribution::area($request('/livewire/update', 'http://x.test/admin/settings')))->toBe('admin')
        ->and(Attribution::area($request('/livewire/update', 'http://x.test/berita')))->toBe('site');
});

it('reports the state in Health', function () {
    expect(CoreChecks::attribution()->status)->toBe(Status::Ok);
});

it('renders the installer license notice', function () {
    $html = Blade::render('<x-dk::license-notice name="accept" error="Wajib" />');

    expect($html)->toContain('data-dk-license-notice')
        ->toContain('name="accept"')
        ->toContain(__('dk::attribution.notice.accept'))
        ->toContain('Wajib');
});
