<?php

declare(strict_types=1);

namespace App\Shop\Stok;

use RuntimeException;

/** A stock change that is not allowed (message is translated). */
class StokException extends RuntimeException {}
