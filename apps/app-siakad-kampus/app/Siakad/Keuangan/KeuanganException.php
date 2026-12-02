<?php

declare(strict_types=1);

namespace App\Siakad\Keuangan;

use RuntimeException;

/** A finance rule was broken; the message is translated and shown to the user. */
class KeuanganException extends RuntimeException {}
