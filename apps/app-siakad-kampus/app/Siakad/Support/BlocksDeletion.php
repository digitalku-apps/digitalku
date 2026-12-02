<?php

declare(strict_types=1);

namespace App\Siakad\Support;

/** Models that refuse deletion while other data still points at them. */
interface BlocksDeletion
{
    /** Translated reason, or null when the record may be deleted. */
    public function deletionBlocker(): ?string;
}
