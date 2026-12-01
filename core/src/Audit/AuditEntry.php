<?php

declare(strict_types=1);

namespace Digitalku\Core\Audit;

use Illuminate\Support\Str;
use LogicException;
use Spatie\Activitylog\Models\Activity;

/**
 * One audit log row. Entries are append-only: never edited from the app;
 * old rows are removed only by the retention job (dk:audit:prune).
 *
 * @property string|null $ip
 * @property string|null $user_agent
 * @property int|null $impersonator_id
 */
class AuditEntry extends Activity
{
    protected $table = 'dk_audit_log';

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Audit entries cannot be changed.'));
    }

    /** Translated event label, e.g. "auth.login" → "Signed in". */
    public function eventLabel(): string
    {
        $event = (string) ($this->event ?? $this->description);
        $key = 'dk::audit.events.'.str_replace('.', '_', $event);

        return __($key) !== $key ? __($key) : Str::headline(str_replace('.', ' ', $event));
    }

    /** "User #5" style label of the subject. */
    public function subjectLabel(): ?string
    {
        if ($this->subject_type === null) {
            return null;
        }

        $subject = $this->subject;
        $name = $subject !== null ? ($subject->getAttribute('name') ?? $subject->getAttribute('title')) : null;

        return class_basename($this->subject_type).' #'.$this->subject_id.(is_string($name) && $name !== '' ? ' · '.$name : '');
    }

    /**
     * Old → new pairs for the diff view.
     *
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public function diff(): array
    {
        $changes = $this->attribute_changes?->toArray() ?? [];
        $old = (array) ($changes['old'] ?? []);
        $new = (array) ($changes['attributes'] ?? []);
        $diff = [];

        foreach (array_unique([...array_keys($old), ...array_keys($new)]) as $key) {
            $diff[(string) $key] = ['old' => $old[$key] ?? null, 'new' => $new[$key] ?? null];
        }

        return $diff;
    }
}
