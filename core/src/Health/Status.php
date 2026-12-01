<?php

declare(strict_types=1);

namespace Digitalku\Core\Health;

enum Status: string
{
    case Ok = 'ok';
    case Warning = 'warning';
    case Failed = 'failed';
    case Skipped = 'skipped';

    public function weight(): int
    {
        return match ($this) {
            self::Failed => 3,
            self::Warning => 2,
            self::Ok => 1,
            self::Skipped => 0,
        };
    }

    public function variant(): string
    {
        return match ($this) {
            self::Failed => 'danger',
            self::Warning => 'warning',
            self::Ok => 'success',
            self::Skipped => 'gray',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Failed => 'circle-x',
            self::Warning => 'triangle-alert',
            self::Ok => 'circle-check',
            self::Skipped => 'circle-minus',
        };
    }
}
