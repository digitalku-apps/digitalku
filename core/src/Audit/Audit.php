<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Support\ActivityLogger;

/**
 * System events in the audit log:
 *   Audit::record('auth.login', subject: $user);
 *   Audit::record('payment.refund', 'payment', $invoice, ['amount' => 10000]);
 * Labels come from "{log}::audit.events.{event with _}" or dk::audit.events.*.
 */
final class Audit
{
    /**
     * @param  array<string, mixed>  $properties
     * @param  array{old?: array<string, mixed>, attributes?: array<string, mixed>}  $changes
     */
    public static function record(
        string $event,
        string $log = 'core',
        ?Model $subject = null,
        array $properties = [],
        array $changes = [],
        Model|int|string|null $causer = null,
    ): void {
        if (! config('activitylog.enabled', true)) {
            return;
        }

        $logger = app(ActivityLogger::class)->useLog($log)->event($event)->withProperties($properties);

        if ($subject !== null) {
            $logger->performedOn($subject);
        }
        if ($changes !== []) {
            $logger->withChanges($changes);
        }
        if ($causer !== null) {
            $logger->causedBy($causer);
        }

        $logger->log($event);
    }

    /** Module name for a class: Digitalku\Modules\Payment\… → payment, App\… → app, else core. */
    public static function logNameFor(string $class): string
    {
        if (preg_match('/^Digitalku\\\\Modules\\\\([^\\\\]+)\\\\/', $class, $m) === 1) {
            return strtolower($m[1]);
        }

        return str_starts_with($class, 'App\\') ? 'app' : 'core';
    }
}
