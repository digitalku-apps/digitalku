<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Auth\Notifications\AccountChangedByAdmin;
use Digitalku\Core\Notifications\DkNotification;
use Digitalku\Core\Notifications\MailLog;
use Digitalku\Core\Notifications\MailLogTable;
use Digitalku\Core\Notifications\MailSettings;
use Digitalku\Core\Notifications\NotificationBell;
use Digitalku\Core\Notifications\NotificationChannels;
use Digitalku\Core\Notifications\NotificationPreferences;
use Digitalku\Core\Notifications\NotificationRegistry;
use Digitalku\Core\Notifications\NotificationsTable;
use Digitalku\Core\Settings\Preferences;
use Digitalku\Core\Users\UserPasswordForm;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

class KrsApproved extends DkNotification
{
    public function type(): string
    {
        return 'siakad.krs.approved';
    }

    public function title(): string
    {
        return 'KRS disetujui';
    }

    public function lines(): array
    {
        return ['KRS semester ganjil Anda disetujui.'];
    }

    public function url(): ?string
    {
        return url('/admin/krs');
    }
}

beforeEach(function () {
    app(NotificationRegistry::class)->type('siakad.krs.approved', 'KRS disetujui');
    config(['mail.default' => 'array']);
});

it('delivers in-app always and email only when it can', function () {
    $user = makeUser();
    $noMail = makeUser(['email' => null]);

    expect(app(NotificationChannels::class)->deliver($user, 'siakad.krs.approved'))->toBe(['database'])  // mail not configured
        ->and(app(NotificationChannels::class)->deliver($noMail, 'siakad.krs.approved'))->toBe(['database']);

    settings()->set('email.smtp.host', 'smtp.example.test');
    expect(app(NotificationChannels::class)->deliver($user, 'siakad.krs.approved'))->toBe(['database', 'mail'])
        ->and(app(NotificationChannels::class)->deliver($noMail, 'siakad.krs.approved'))->toBe(['database']);
});

it('follows the user channel choice except for mandatory types', function () {
    $user = makeUser();
    $this->actingAs($user);

    Livewire::test(NotificationPreferences::class)
        ->assertSee('KRS disetujui')
        ->call('toggle', 'siakad.krs.approved', 'mail');
    expect(app(NotificationChannels::class)->chosen($user, 'siakad.krs.approved'))->toBe(['database']);

    Livewire::test(NotificationPreferences::class)->call('toggle', 'siakad.krs.approved', 'mail');
    expect(app(Preferences::class)->raw($user, 'notify.siakad.krs.approved'))->toBeNull(); // back to default

    Livewire::test(NotificationPreferences::class)->call('toggle', 'core.security.new_device', 'mail')->assertStatus(422);
});

it('stores in-app notifications and shows them in the bell', function () {
    $user = makeUser();
    $user->notify(new KrsApproved);
    $this->actingAs($user);

    Livewire::test(NotificationBell::class)
        ->assertSee('KRS disetujui')->assertSeeHtml('data-dk-bell-count')
        ->call('open', $user->notifications()->first()->id)->assertRedirect(url('/admin/krs'));

    expect($user->unreadNotifications()->count())->toBe(0);

    $user->notify(new KrsApproved);
    Livewire::test(NotificationBell::class)->call('markAllRead')->assertDontSeeHtml('data-dk-bell-count');
});

it('lists, marks and deletes only own notifications', function () {
    $user = makeUser();
    $other = makeUser();
    $user->notify(new KrsApproved);
    $other->notify(new KrsApproved);
    $this->actingAs($user);

    $this->get('/admin/notifications')->assertOk();
    $id = $user->notifications()->first()->id;

    Livewire::test(NotificationsTable::class)
        ->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
        ->call('runAction', 'read', $id);
    expect($user->notifications()->first()->read_at)->not->toBeNull();

    Livewire::test(NotificationsTable::class)->call('runAction', 'delete', $other->notifications()->first()->id)->assertNotFound();
    Livewire::test(NotificationsTable::class)->call('runAction', 'delete', $id);
    expect($user->notifications()->count())->toBe(0)->and($other->notifications()->count())->toBe(1);
});

it('tells the user when an admin sets their password', function () {
    Notification::fake();
    $this->actingAs(makeUser(['name' => 'Admin Satu'], [PermissionRegistry::ADMIN]));
    $budi = makeUser();

    Livewire::test(UserPasswordForm::class)->call('open', ['id' => $budi->id])
        ->set('data.password', 'BaruSekali9')->set('data.password_confirmation', 'BaruSekali9')->call('submit');

    Notification::assertSentTo($budi, AccountChangedByAdmin::class, fn ($n) => $n->change === 'password_set' && $n->admin === 'Admin Satu');
});

it('sends branded email and logs delivery', function () {
    settings()->set('email.smtp.host', 'smtp.example.test');
    settings()->set('general.identity.name', 'Kampus Contoh');
    settings()->set('branding.colors.primary', '#7c3aed');
    config(['mail.default' => 'array']);
    app('mail.manager')->forgetMailers();
    config(['mail.default' => 'array']); // keep the array transport for the test

    $mail = (new KrsApproved)->toMail(makeUser())->render();
    expect((string) $mail)->toContain('Kampus Contoh', 'KRS semester ganjil', 'background-color: #7c3aed')->not->toContain('Powered by');

    $user = makeUser();
    $user->notify(new KrsApproved);
    expect(DB::table(MailLog::TABLE)->where('status', 'sent')->value('subject'))->toBe('KRS disetujui');
});

it('applies SMTP settings to the mailer config', function () {
    settings()->set('email.smtp.host', 'mail.kampus.test');
    settings()->set('email.smtp.port', 465);
    settings()->set('email.smtp.encryption', 'ssl');
    settings()->set('email.sender.from_address', 'noreply@kampus.test');

    MailSettings::apply(config());

    expect(config('mail.default'))->toBe('smtp')
        ->and(config('mail.mailers.smtp.host'))->toBe('mail.kampus.test')
        ->and(config('mail.mailers.smtp.scheme'))->toBe('smtps')
        ->and(config('mail.from.address'))->toBe('noreply@kampus.test');
});

it('sends a test email from the email log page and logs failures', function () {
    $this->actingAs(makeSuperAdmin());
    settings()->set('email.smtp.host', 'invalid.host.test');
    settings()->set('email.smtp.port', 1);

    Livewire::test(MailLogTable::class)->set('testEmail', 'a@b.test')->call('sendTest')->assertDispatched('dk-toast', type: 'danger');
    expect(DB::table(MailLog::TABLE)->where('status', 'failed')->count())->toBe(1);

    $this->actingAs(makeUser())->get('/admin/mail-log')->assertForbidden();
});

it('prunes old notifications and email log', function () {
    $user = makeUser();
    $user->notify(new KrsApproved);
    DB::table('notifications')->update(['created_at' => now()->subDays(100)]);
    app(MailLog::class)->write('x@y.test', 'old', 'sent');
    DB::table(MailLog::TABLE)->update(['created_at' => now()->subDays(40)]);

    $this->artisan('dk:notifications:prune')->assertSuccessful();
    expect(DB::table('notifications')->count())->toBe(0)->and(DB::table(MailLog::TABLE)->count())->toBe(0);
});
