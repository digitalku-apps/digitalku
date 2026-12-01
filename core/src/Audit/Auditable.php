<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

/**
 * Record create / update / delete of a model in the audit log.
 * Only changed attributes are stored; sensitive ones are masked.
 *
 * Override auditOptions() to narrow what is logged, auditLogName() for the
 * module column (defaults to the module namespace, "app" or "core").
 */
trait Auditable
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return $this->auditOptions()->useLogName($this->auditLogName());
    }

    protected function auditOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logAll()
            ->logExcept(['created_at', 'updated_at', 'remember_token', 'last_login_at', 'last_login_ip'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    public function auditLogName(): string
    {
        return Audit::logNameFor(static::class);
    }
}
