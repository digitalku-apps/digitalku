<?php

declare(strict_types=1);

namespace Digitalku\Core\Notifications;

use Illuminate\Database\Eloquent\Model;

/** Read-only row of dk_mail_log. */
class MailLogEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = MailLog::TABLE;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
