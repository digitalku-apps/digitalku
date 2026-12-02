<?php

declare(strict_types=1);

namespace App\Siakad\Nilai;

use RuntimeException;

/** A grading rule was not met; the message is shown to the user as is. */
class NilaiException extends RuntimeException {}
