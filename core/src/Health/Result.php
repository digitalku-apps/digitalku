<?php

declare(strict_types=1);

namespace Digitalku\Core\Health;

/** Outcome of one health check. */
final class Result
{
    public function __construct(
        public readonly Status $status,
        public readonly string $message,
        public readonly ?string $hint = null,
        public readonly ?string $actionUrl = null,
    ) {}

    public static function ok(string $message): self
    {
        return new self(Status::Ok, $message);
    }

    public static function warning(string $message, ?string $hint = null, ?string $actionUrl = null): self
    {
        return new self(Status::Warning, $message, $hint, $actionUrl);
    }

    public static function failed(string $message, ?string $hint = null, ?string $actionUrl = null): self
    {
        return new self(Status::Failed, $message, $hint, $actionUrl);
    }

    public static function skipped(string $message): self
    {
        return new self(Status::Skipped, $message);
    }

    /** @return array{status: string, message: string, hint: string|null, action_url: string|null} */
    public function toArray(): array
    {
        return ['status' => $this->status->value, 'message' => $this->message, 'hint' => $this->hint, 'action_url' => $this->actionUrl];
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            Status::tryFrom((string) ($data['status'] ?? '')) ?? Status::Skipped,
            (string) ($data['message'] ?? ''),
            isset($data['hint']) ? (string) $data['hint'] : null,
            isset($data['action_url']) ? (string) $data['action_url'] : null,
        );
    }
}
