<?php

declare(strict_types=1);

namespace Digitalku\Core\Settings;

use Digitalku\Core\Settings\Actions\SendTestEmail;
use Digitalku\Core\Settings\Actions\TestRemoteStorage;
use Digitalku\Core\Settings\Fields\Options;
use Digitalku\Core\System\RemoteStorage;

/**
 * Settings owned by core. Labels live in lang/{locale}/settings.php.
 */
final class CoreSettings
{
    public static function register(SettingsRegistry $s): void
    {
        $t = fn (string $key) => "dk::settings.{$key}";

        $s->category('general', $t('general.label'))->icon('building')->order(10)->permission('core.settings.general')
            ->card('identity', $t('general.identity.label'), function (Card $c) use ($t) {
                $c->text('name')->label($t('general.identity.name'))->default('Digitalku')->rules('required|string|max:150');
                $c->text('short_name')->label($t('general.identity.short_name'))->rules('nullable|string|max:30');
                $c->textarea('address')->label($t('general.identity.address'))->rules('nullable|string|max:500');
                $c->text('phone')->label($t('general.identity.phone'))->rules('nullable|string|max:30');
                $c->email('email')->label($t('general.identity.email'))->rules('nullable|email');
                $c->url('website')->label($t('general.identity.website'))->rules('nullable|url');
                $c->keywords(['institusi', 'institution', 'kontak', 'contact']);
            })
            ->card('regional', $t('general.regional.label'), function (Card $c) use ($t) {
                $c->timezone('timezone')->label($t('general.regional.timezone'))->default('Asia/Jakarta')
                    ->rules('required|timezone')->userOverridable();
                $c->select('date_format')->label($t('general.regional.date_format'))->default('d/m/Y')
                    ->options(Options::dateFormats())->rules('required|string')->userOverridable();
                $c->currency('currency')->label($t('general.regional.currency'))->default('IDR')->rules('required|string|size:3');
            });

        $s->category('branding', $t('branding.label'))->icon('palette')->order(20)->permission('core.settings.branding')
            ->card('logos', $t('branding.logos.label'), function (Card $c) use ($t) {
                $c->image('logo_light')->label($t('branding.logos.logo_light'));
                $c->image('logo_dark')->label($t('branding.logos.logo_dark'));
                $c->image('logo_icon')->label($t('branding.logos.logo_icon'));
                $c->image('favicon')->label($t('branding.logos.favicon'));
                $c->image('logo_document')->label($t('branding.logos.logo_document'));
            })
            ->card('colors', $t('branding.colors.label'), function (Card $c) use ($t) {
                $hex = 'nullable|regex:/^#[0-9a-fA-F]{6}$/';
                $c->color('primary')->label($t('branding.colors.primary'))->default('#1677ff')->rules('required|regex:/^#[0-9a-fA-F]{6}$/');
                $c->color('secondary')->label($t('branding.colors.secondary'))->help($t('branding.colors.auto_help'))->rules($hex);
                $c->color('accent')->label($t('branding.colors.accent'))->help($t('branding.colors.auto_help'))->rules($hex);
                $c->radio('mode')->label($t('branding.colors.mode'))->default('system')
                    ->options(['light' => $t('branding.colors.mode_light'), 'dark' => $t('branding.colors.mode_dark'), 'system' => $t('branding.colors.mode_system')])
                    ->rules('required|in:light,dark,system')->userOverridable();
                $c->keywords(['warna', 'color', 'tema', 'theme', 'dark mode']);
            })
            ->card('fonts', $t('branding.fonts.label'), function (Card $c) use ($t) {
                $c->select('heading')->label($t('branding.fonts.heading'))->default('Public Sans')->options(Options::fonts())->rules('required|string');
                $c->select('body')->label($t('branding.fonts.body'))->default('Public Sans')->options(Options::fonts())->rules('required|string');
            });

        $s->category('appearance', $t('appearance.label'))->icon('layout')->order(30)->permission('core.settings.appearance')
            ->card('admin', $t('appearance.admin.label'), function (Card $c) use ($t) {
                $c->radio('density')->label($t('appearance.admin.density'))->default('normal')
                    ->options(['compact' => $t('appearance.admin.density_compact'), 'normal' => $t('appearance.admin.density_normal')])
                    ->rules('required|in:compact,normal')->userOverridable();
            })
            ->card('frontend', $t('appearance.frontend.label'), function (Card $c) use ($t) {
                $c->description($t('appearance.frontend.description'));
                $c->radio('mode')->label($t('appearance.frontend.mode'))->default('theme')
                    ->options(['theme' => $t('appearance.frontend.mode_theme'), 'off' => $t('appearance.frontend.mode_off'), 'redirect' => $t('appearance.frontend.mode_redirect')])
                    ->rules('required|in:theme,off,redirect');
                $c->url('redirect_url')->label($t('appearance.frontend.redirect_url'))->help($t('appearance.frontend.redirect_url_help'))
                    ->visibleWhen('mode', 'redirect')->rules('nullable|url:https,http|max:500');
                $c->keywords(['frontend', 'situs', 'website', 'theme', 'nonaktif', 'disable']);
            })
            ->card('theme', $t('appearance.theme.label'), function (Card $c) use ($t) {
                $c->description($t('appearance.theme.description'));
                $c->view('dk::admin.settings.theme-picker');
                $c->keywords(['theme', 'tema', 'template', 'frontend']);
            });

        $s->category('security', $t('security.label'))->icon('shield-check')->order(40)->permission('core.settings.security')->confirmPassword()
            ->card('password', $t('security.password.label'), function (Card $c) use ($t) {
                $c->number('min_length')->label($t('security.password.min_length'))->default(8)->rules('required|integer|min:6|max:128');
                $c->toggle('require_uppercase')->label($t('security.password.require_uppercase'))->default(true);
                $c->toggle('require_number')->label($t('security.password.require_number'))->default(true);
                $c->toggle('require_symbol')->label($t('security.password.require_symbol'))->default(false);
                $c->toggle('reject_breached')->label($t('security.password.reject_breached'))->help($t('security.password.reject_breached_help'))->default(false);
            })
            ->card('two_factor', $t('security.two_factor.label'), function (Card $c) use ($t) {
                $c->multiselect('required_roles')->label($t('security.two_factor.required_roles'))
                    ->default([])->options(Options::roles(...))->rules('array');
                $c->multiselect('methods')->label($t('security.two_factor.methods'))->default(['totp', 'email'])
                    ->options(['totp' => $t('security.two_factor.method_totp'), 'email' => $t('security.two_factor.method_email')])
                    ->rules('required|array|min:1');
                $c->keywords(['2fa', 'otp', 'authenticator']);
            })
            ->card('session', $t('security.session.label'), function (Card $c) use ($t) {
                $c->number('lifetime')->label($t('security.session.lifetime'))->default(120)->rules('required|integer|min:5|max:43200');
                $c->toggle('notify_new_device')->label($t('security.session.notify_new_device'))->default(true);
            })
            ->card('login', $t('security.login.label'), function (Card $c) use ($t) {
                $c->number('max_attempts')->label($t('security.login.max_attempts'))->default(5)->rules('required|integer|min:1|max:100');
            });

        $s->category('email', $t('email.label'))->icon('mail')->order(50)->permission('core.settings.email')
            ->card('smtp', $t('email.smtp.label'), function (Card $c) use ($t) {
                $c->text('host')->label($t('email.smtp.host'))->rules('nullable|string|max:255');
                $c->number('port')->label($t('email.smtp.port'))->default(587)->rules('nullable|integer|between:1,65535');
                $c->select('encryption')->label($t('email.smtp.encryption'))->default('tls')
                    ->options(['tls' => 'TLS', 'ssl' => 'SSL', 'none' => $t('email.smtp.encryption_none')])->rules('required|in:tls,ssl,none');
                $c->text('username')->label($t('email.smtp.username'))->rules('nullable|string|max:255');
                $c->secret('password')->label($t('email.smtp.password'))->rules('nullable|string|max:255');
                $c->keywords(['smtp', 'mail', 'surel']);
                $c->action('test', $t('email.smtp.test'), SendTestEmail::class);
            })
            ->card('sender', $t('email.sender.label'), function (Card $c) use ($t) {
                $c->text('from_name')->label($t('email.sender.from_name'))->rules('nullable|string|max:150');
                $c->email('from_address')->label($t('email.sender.from_address'))->rules('nullable|email');
                $c->email('reply_to')->label($t('email.sender.reply_to'))->rules('nullable|email');
            });

        $s->category('language', $t('language.label'))->icon('languages')->order(60)->permission('core.settings.language')
            ->card('default', $t('language.default.label'), function (Card $c) use ($t) {
                $c->locale('locale')->label($t('language.default.locale'))->default('id')
                    ->options(Options::locales())->rules('required|string')->userOverridable();
                $c->multiselect('active')->label($t('language.default.active'))->default(['id', 'en'])
                    ->options(Options::locales())->rules('required|array|min:1');
                $c->view('dk::admin.settings.rtl-warning');
            });

        $s->category('storage', 'dk::storage.label')->icon('hard-drive')->order(80)->permission('core.settings.storage')->confirmPassword()
            ->card('remote', 'dk::storage.remote.label', function (Card $c) {
                $l = fn (string $key) => "dk::storage.remote.{$key}";
                $c->description($l('description'));
                $c->select('driver')->label($l('driver'))->default('none')
                    ->options(fn () => array_combine(RemoteStorage::DRIVERS, array_map(fn ($d) => __('dk::storage.drivers.'.$d), RemoteStorage::DRIVERS)))
                    ->rules('required|in:'.implode(',', RemoteStorage::DRIVERS));
                $c->text('endpoint')->label($l('endpoint'))->help($l('endpoint_help'))->rules('nullable|url|max:255');
                $c->text('region')->label($l('region'))->help($l('region_help'))->rules('nullable|string|max:50');
                $c->text('bucket')->label($l('bucket'))->rules('nullable|string|max:100');
                $c->text('key')->label($l('key'))->rules('nullable|string|max:255');
                $c->secret('secret')->label($l('secret'))->rules('nullable|string|max:255');
                $c->text('prefix')->label($l('prefix'))->help($l('prefix_help'))->rules('nullable|string|max:150');
                $c->url('url')->label($l('url'))->help($l('url_help'))->rules('nullable|url|max:255');
                $c->toggle('path_style')->label($l('path_style'))->help($l('path_style_help'))->default(false);
                $c->action('test', $l('test'), TestRemoteStorage::class);
                $c->saved(fn () => RemoteStorage::register());
                $c->keywords(['s3', 'r2', 'cloudflare', 'minio', 'wasabi', 'disk', 'penyimpanan', 'storage']);
            });

        $s->category('system', $t('system.label'))->icon('server')->order(90)->permission('core.settings.system')->confirmPassword()
            ->card('maintenance', $t('system.maintenance.label'), function (Card $c) use ($t) {
                $c->description($t('system.maintenance.description'));
                $c->toggle('enabled')->label($t('system.maintenance.enabled'))->default(false);
                $c->text('title')->label($t('system.maintenance.title'))->translatable()->visibleWhen('enabled', true)->rules('nullable|array');
                $c->textarea('message')->label($t('system.maintenance.message'))->translatable()->visibleWhen('enabled', true)->rules('nullable|array');
                $c->text('eta')->label($t('system.maintenance.eta'))->help($t('system.maintenance.eta_help'))->visibleWhen('enabled', true)->rules('nullable|date');
                $c->textarea('allowed_ips')->label($t('system.maintenance.allowed_ips'))->help($t('system.maintenance.allowed_ips_help'))
                    ->visibleWhen('enabled', true)->rules('nullable|string|max:5000');
                $c->keywords(['maintenance', 'pemeliharaan', '503', 'down']);
            })
            ->card('scheduler', $t('system.scheduler.label'), function (Card $c) use ($t) {
                $c->description($t('system.scheduler.description'));
                $c->radio('mode')->label($t('system.scheduler.mode'))->default('auto')
                    ->options(['auto' => $t('system.scheduler.mode_auto'), 'cron' => $t('system.scheduler.mode_cron'), 'fallback' => $t('system.scheduler.mode_fallback')])
                    ->rules('required|in:auto,cron,fallback');
                $c->view('dk::admin.settings.scheduler-status');
                $c->keywords(['cron', 'scheduler', 'jadwal', 'queue', 'antrean']);
            })
            ->card('retention', $t('system.retention.label'), function (Card $c) use ($t) {
                $c->number('audit_days')->label($t('system.retention.audit_days'))->help($t('system.retention.zero_forever'))
                    ->default(365)->rules('required|integer|min:0');
                $c->number('notification_days')->label($t('system.retention.notification_days'))->default(90)->rules('required|integer|min:0');
                $c->number('log_days')->label($t('system.retention.log_days'))->default(14)->rules('required|integer|min:1');
            });
    }
}
