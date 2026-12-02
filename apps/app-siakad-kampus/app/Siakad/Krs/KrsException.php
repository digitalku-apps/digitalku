<?php

declare(strict_types=1);

namespace App\Siakad\Krs;

use RuntimeException;

/** A KRS rule was not met; the message is shown to the user as is. */
class KrsException extends RuntimeException {}
