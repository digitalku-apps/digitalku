<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Spatie\Activitylog\Actions\LogActivityAction;

/** Masks sensitive values and adds request context before an entry is saved. */
class AuditLogAction extends LogActivityAction
{
    protected function transformChanges(Model $activity): void
    {
        foreach (['attribute_changes', 'properties'] as $attribute) {
            $value = $activity->getAttribute($attribute);
            if ($value instanceof Collection) {
                $activity->setAttribute($attribute, collect(Sensitive::mask($value->toArray())));
            }
        }

        if (app()->bound('request') && (! app()->runningInConsole() || app()->runningUnitTests())) {
            $request = request();
            $activity->setAttribute('ip', $activity->getAttribute('ip') ?? $request->ip());
            $activity->setAttribute('user_agent', $activity->getAttribute('user_agent') ?? mb_substr((string) $request->userAgent(), 0, 500));
        }

        if (app()->bound('session') && app('session')->isStarted()) {
            $impersonator = app('session')->get('dk.impersonator_id');
            if (is_int($impersonator) || is_string($impersonator)) {
                $activity->setAttribute('impersonator_id', (int) $impersonator);
            }
        }
    }
}
