<?php

declare(strict_types=1);

namespace Digitalku\Core\System;

use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache as CacheFacade;
use Throwable;

/**
 * Scheduler status and the no-cron fallback (spec 07 §9): without a cron job
 * the scheduler and the database queue run after a response was sent, at most
 * once a minute, under a lock.
 */
class Scheduler
{
    public const LAST = 'dk.scheduler.last';

    public const MODE = 'system.scheduler.mode';

    /** Without a cron heartbeat for this long, "auto" switches to the fallback. */
    public const CRON_GRACE_SECONDS = 180;

    private bool $fallbackRunning = false;

    public function __construct(private readonly Cache $cache) {}

    public function heartbeat(?string $via = null): void
    {
        $this->cache->forever(self::LAST, ['at' => now()->getTimestamp(), 'via' => $via ?? ($this->fallbackRunning ? 'fallback' : 'cron')]);
    }

    /** @return array{at: Carbon, via: string}|null */
    public function last(): ?array
    {
        $data = $this->cache->get(self::LAST);
        if (! is_array($data) || ! is_int($data['at'] ?? null)) {
            return null;
        }

        return ['at' => Carbon::createFromTimestamp($data['at']), 'via' => (string) ($data['via'] ?? 'cron')];
    }

    public function mode(): string
    {
        $mode = (string) setting(self::MODE, 'auto');

        return in_array($mode, ['auto', 'cron', 'fallback'], true) ? $mode : 'auto';
    }

    public function cronActive(): bool
    {
        $last = $this->last();

        return $last !== null && $last['via'] === 'cron' && $last['at']->diffInSeconds(now()) <= self::CRON_GRACE_SECONDS;
    }

    public function shouldRunFallback(): bool
    {
        return match ($this->mode()) {
            'fallback' => true,
            'cron' => false,
            default => ! $this->cronActive(),
        };
    }

    /** Run once per minute at most (after the response was sent). */
    public function runFallback(): bool
    {
        if (! $this->cache->add('dk.scheduler.fallback.'.now()->format('YmdHi'), 1, 120)) {
            return false;
        }

        $lock = CacheFacade::lock('dk.scheduler.fallback', 110);
        if (! $lock->get()) {
            return false;
        }

        $this->fallbackRunning = true;
        try {
            @set_time_limit(120);
            $this->heartbeat('fallback'); // Artisan::call() does not fire CommandStarting
            Artisan::call('schedule:run');
            if (config('queue.default') === 'database') {
                Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 30, '--tries' => 3, '--quiet' => true]);
            }
        } catch (Throwable $e) {
            report($e);
        } finally {
            $this->fallbackRunning = false;
            $lock->release();
        }

        return true;
    }

    public function cronLine(): string
    {
        return '* * * * * cd '.base_path().' && php artisan schedule:run >> /dev/null 2>&1';
    }
}
