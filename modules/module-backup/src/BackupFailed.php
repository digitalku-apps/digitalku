<?php

declare(strict_types=1);

namespace Digitalku\Modules\Backup;

use RuntimeException;

/** A backup or restore could not be completed; the message is shown to the admin. */
class BackupFailed extends RuntimeException {}
