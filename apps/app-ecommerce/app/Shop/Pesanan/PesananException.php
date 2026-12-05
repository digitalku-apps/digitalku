<?php

declare(strict_types=1);

namespace App\Shop\Pesanan;

use RuntimeException;

/** Order rule broken (message is safe to show to the user). */
class PesananException extends RuntimeException {}
