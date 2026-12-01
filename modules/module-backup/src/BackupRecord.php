<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use Digitalku\Core\Auth\Users;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One row of the backup history (dk_backups).
 *
 * @property int $id
 * @property string $type
 * @property list<string> $disks
 * @property string|null $path
 * @property int|null $size
 * @property string|null $checksum
 * @property string $status
 * @property string $trigger
 * @property string|null $method
 * @property bool $encrypted
 * @property array<string, mixed>|null $manifest
 * @property int|null $created_by
 * @property Carbon|null $started_at
 * @property Carbon|null $finished_at
 * @property string|null $error
 * @property string|null $note
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class BackupRecord extends Model
{
    public const TYPES = ['database', 'files', 'full'];

    public const STATUSES = ['running', 'success', 'failed'];

    public const TRIGGERS = ['manual', 'scheduled', 'pre-update', 'pre-restore', 'upload'];

    protected $table = 'dk_backups';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'disks' => 'array',
            'manifest' => 'array',
            'encrypted' => 'boolean',
            'size' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Model, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(Users::model(), 'created_by');
    }

    public function includesDatabase(): bool
    {
        return in_array($this->type, ['database', 'full'], true);
    }

    public function includesFiles(): bool
    {
        return in_array($this->type, ['files', 'full'], true);
    }
}
