<?php

declare(strict_types=1);

namespace Digitalku\Core\Health;

use Digitalku\Core\Attribution\Attribution;
use Digitalku\Core\Auth\Mail;
use Digitalku\Core\Notifications\MailLog;
use Digitalku\Core\System\RemoteStorage;
use Digitalku\Core\System\Scheduler;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Health checks owned by core (spec 09 §6). */
final class CoreChecks
{
    /** PHP extensions the platform needs. */
    public const EXTENSIONS = ['pdo', 'mbstring', 'openssl', 'tokenizer', 'ctype', 'fileinfo', 'curl', 'zip', 'intl', 'gd', 'bcmath', 'xml', 'dom'];

    public static function register(HealthRegistry $health): void
    {
        $t = fn (string $key) => "dk::health.{$key}";

        $health->group('server', $t('groups.server'), 10)
            ->group('folders', $t('groups.folders'), 20)
            ->group('security', $t('groups.security'), 30)
            ->group('schedule', $t('groups.schedule'), 40)
            ->group('email', $t('groups.email'), 50)
            ->group('storage', $t('groups.storage'), 60)
            ->group('license', $t('groups.license'), 90);

        $health->check('php', 'server', $t('checks.php'), self::php(...), 10)
            ->check('extensions', 'server', $t('checks.extensions'), self::extensions(...), 20)
            ->check('limits', 'server', $t('checks.limits'), self::limits(...), 30)
            ->check('exec', 'server', $t('checks.exec'), self::exec(...), 40)
            ->check('writable', 'folders', $t('checks.writable'), self::writable(...), 10)
            ->check('disk', 'folders', $t('checks.disk'), self::disk(...), 20)
            ->check('debug', 'security', $t('checks.debug'), self::debug(...), 10)
            ->check('env_public', 'security', $t('checks.env_public'), self::envPublic(...), 20)
            ->check('https', 'security', $t('checks.https'), self::https(...), 30)
            ->check('scheduler', 'schedule', $t('checks.scheduler'), self::scheduler(...), 10)
            ->check('queue', 'schedule', $t('checks.queue'), self::queue(...), 20)
            ->check('smtp', 'email', $t('checks.smtp'), self::smtp(...), 10)
            ->check('mail_sent', 'email', $t('checks.mail_sent'), self::mailSent(...), 20)
            ->check('remote_storage', 'storage', $t('checks.remote_storage'), self::remoteStorage(...), 10)
            ->check('storage_link', 'storage', $t('checks.storage_link'), self::storageLink(...), 20)
            ->check('attribution', 'license', $t('checks.attribution'), self::attribution(...), 10);
    }

    public static function php(): Result
    {
        return version_compare(PHP_VERSION, '8.4.0', '>=')
            ? Result::ok('PHP '.PHP_VERSION)
            : Result::failed('PHP '.PHP_VERSION, __('dk::health.hints.php'));
    }

    public static function extensions(): Result
    {
        $missing = array_values(array_filter(self::EXTENSIONS, fn (string $ext) => ! extension_loaded($ext)));

        return $missing === []
            ? Result::ok(__('dk::health.messages.extensions_ok', ['count' => count(self::EXTENSIONS)]))
            : Result::failed(__('dk::health.messages.extensions_missing', ['list' => implode(', ', $missing)]), __('dk::health.hints.extensions'));
    }

    public static function limits(): Result
    {
        $memory = self::bytes((string) ini_get('memory_limit'));
        $upload = min(self::bytes((string) ini_get('upload_max_filesize')), self::bytes((string) ini_get('post_max_size')));
        $message = __('dk::health.messages.limits', ['memory' => ini_get('memory_limit'), 'upload' => ini_get('upload_max_filesize'), 'time' => ini_get('max_execution_time')]);

        if (($memory !== -1 && $memory < 128 * 1024 * 1024) || ($upload !== -1 && $upload < 8 * 1024 * 1024)) {
            return Result::warning($message, __('dk::health.hints.limits'));
        }

        return Result::ok($message);
    }

    public static function exec(): Result
    {
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));

        return function_exists('proc_open') && ! in_array('proc_open', $disabled, true)
            ? Result::ok(__('dk::health.messages.exec_ok'))
            : Result::warning(__('dk::health.messages.exec_missing'), __('dk::health.hints.exec'));
    }

    public static function writable(): Result
    {
        $paths = [storage_path(), storage_path('app'), storage_path('logs'), storage_path('framework'), app()->bootstrapPath('cache')];
        $bad = array_values(array_filter($paths, fn (string $p) => ! is_dir($p) || ! is_writable($p)));

        return $bad === []
            ? Result::ok(__('dk::health.messages.writable_ok'))
            : Result::failed(__('dk::health.messages.writable_bad', ['list' => implode(', ', array_map(fn ($p) => str_replace(base_path().'/', '', $p), $bad))]), __('dk::health.hints.writable'));
    }

    public static function disk(): Result
    {
        $free = @disk_free_space(storage_path());
        if ($free === false) {
            return Result::skipped(__('dk::health.messages.disk_unknown'));
        }

        $message = __('dk::health.messages.disk', ['free' => self::human((int) $free)]);

        return match (true) {
            $free < 200 * 1024 * 1024 => Result::failed($message, __('dk::health.hints.disk')),
            $free < 1024 * 1024 * 1024 => Result::warning($message, __('dk::health.hints.disk')),
            default => Result::ok($message),
        };
    }

    public static function debug(): Result
    {
        if (! config('app.debug')) {
            return Result::ok(__('dk::health.messages.debug_off'));
        }

        return app()->environment('production')
            ? Result::failed(__('dk::health.messages.debug_on'), __('dk::health.hints.debug'))
            : Result::warning(__('dk::health.messages.debug_on_dev', ['env' => app()->environment()]));
    }

    public static function envPublic(): Result
    {
        if (app()->runningUnitTests()) {
            return Result::skipped(__('dk::health.messages.skipped_tests'));
        }

        try {
            $response = Http::timeout(4)->withoutRedirecting()->get(rtrim((string) config('app.url'), '/').'/.env');
        } catch (Throwable) {
            return Result::skipped(__('dk::health.messages.env_unreachable'));
        }

        return $response->successful() && str_contains($response->body(), 'APP_KEY')
            ? Result::failed(__('dk::health.messages.env_public'), __('dk::health.hints.env_public'))
            : Result::ok(__('dk::health.messages.env_private'));
    }

    public static function https(): Result
    {
        if (str_starts_with((string) config('app.url'), 'https://')) {
            return Result::ok(__('dk::health.messages.https_on'));
        }

        return app()->environment('production')
            ? Result::warning(__('dk::health.messages.https_off'), __('dk::health.hints.https'))
            : Result::skipped(__('dk::health.messages.https_dev'));
    }

    public static function scheduler(): Result
    {
        $scheduler = app(Scheduler::class);
        $last = $scheduler->last();
        $url = route('dk.admin.settings', ['category' => 'system']).'#card-scheduler';

        if ($last === null) {
            return Result::failed(__('dk::health.messages.scheduler_never'), __('dk::health.hints.scheduler', ['line' => $scheduler->cronLine()]), $url);
        }

        $message = __('dk::health.messages.scheduler_last', ['time' => $last['at']->diffForHumans(), 'via' => __('dk::health.via.'.$last['via'])]);
        $minutes = $last['at']->diffInMinutes(now());

        return match (true) {
            $minutes > 60 * 24 => Result::failed($message, __('dk::health.hints.scheduler', ['line' => $scheduler->cronLine()]), $url),
            $minutes > 60 || $last['via'] === 'fallback' => Result::warning($message, __('dk::health.hints.scheduler', ['line' => $scheduler->cronLine()]), $url),
            default => Result::ok($message),
        };
    }

    public static function queue(): Result
    {
        if (config('queue.default') !== 'database') {
            return Result::ok(__('dk::health.messages.queue_driver', ['driver' => (string) config('queue.default')]));
        }

        $jobs = (string) config('queue.connections.database.table', 'jobs');
        $failedTable = (string) config('queue.failed.table', 'failed_jobs');
        $pending = Schema::hasTable($jobs) ? DB::table($jobs)->count() : 0;
        $oldest = Schema::hasTable($jobs) ? DB::table($jobs)->min('created_at') : null;
        $failed = Schema::hasTable($failedTable) ? DB::table($failedTable)->count() : 0;
        $message = __('dk::health.messages.queue', ['pending' => $pending, 'failed' => $failed]);

        if ($failed > 0 || ($oldest !== null && now()->getTimestamp() - (int) $oldest > 30 * 60)) {
            return Result::warning($message, __('dk::health.hints.queue'));
        }

        return Result::ok($message);
    }

    public static function smtp(): Result
    {
        return Mail::isConfigured()
            ? Result::ok(__('dk::health.messages.smtp_ok', ['host' => (string) (setting('email.smtp.host') ?: config('mail.default'))]))
            : Result::warning(__('dk::health.messages.smtp_missing'), __('dk::health.hints.smtp'), route('dk.admin.settings', ['category' => 'email']));
    }

    public static function mailSent(): Result
    {
        if (! Schema::hasTable(MailLog::TABLE)) {
            return Result::skipped(__('dk::health.messages.mail_none'));
        }

        $last = DB::table(MailLog::TABLE)->latest('id')->first(['status', 'created_at', 'error']);
        if ($last === null) {
            return Result::skipped(__('dk::health.messages.mail_none'));
        }

        $time = Carbon::parse((string) $last->created_at)->diffForHumans();

        return $last->status === 'sent'
            ? Result::ok(__('dk::health.messages.mail_ok', ['time' => $time]))
            : Result::warning(__('dk::health.messages.mail_failed', ['time' => $time, 'error' => (string) $last->error]), null, route('dk.admin.mail-log.index'));
    }

    public static function remoteStorage(): Result
    {
        if (! RemoteStorage::configured()) {
            return Result::skipped(__('dk::health.messages.storage_local'));
        }

        $error = RemoteStorage::test();

        return $error === null
            ? Result::ok(__('dk::health.messages.storage_ok', ['bucket' => (string) setting('storage.remote.bucket')]))
            : Result::failed(__('dk::health.messages.storage_failed', ['error' => $error]), null, route('dk.admin.settings', ['category' => 'storage']));
    }

    /** Local "public" disk files are served through public/storage (php artisan storage:link). */
    public static function storageLink(): Result
    {
        if (config('filesystems.disks.public.driver') !== 'local') {
            return Result::skipped(__('dk::health.messages.storage_local'));
        }

        return is_dir(public_path('storage'))
            ? Result::ok(__('dk::health.messages.storage_link_ok'))
            : Result::warning(__('dk::health.messages.storage_link_missing'), __('dk::health.hints.storage_link'));
    }

    public static function attribution(): Result
    {
        $violations = Attribution::violations();
        if ($violations === []) {
            return Result::ok(__('dk::attribution.health.ok'));
        }

        $area = array_key_first($violations);
        $v = $violations[$area];
        $hint = __('dk::attribution.health.hint');

        return $v['deadline']->isPast()
            ? Result::failed(__('dk::attribution.health.blocked', ['page' => $v['url']]), $hint, route('dk.admin.about'))
            : Result::warning(__('dk::attribution.health.missing', ['page' => $v['url'], 'time' => $v['deadline']->translatedFormat('j F Y, H:i')]), $hint, route('dk.admin.about'));
    }

    /** "256M" → bytes (-1 = unlimited). */
    public static function bytes(string $value): int
    {
        $value = trim($value);
        if ($value === '' || $value === '-1') {
            return -1;
        }
        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    public static function human(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }

        return number_format($value, $i === 0 ? 0 : 1).' '.$units[$i];
    }
}
