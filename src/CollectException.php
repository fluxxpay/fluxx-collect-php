<?php

declare(strict_types=1);

namespace Fluxx\Collect;

use RuntimeException;

final class CollectException extends RuntimeException
{
    public function __construct(
        public readonly int $status,
        public readonly array $body,
        ?string $message = null,
    ) {
        $text = $message
            ?? ($body['error'] ?? $body['detail'] ?? "Erreur API Collect (HTTP {$status})");
        parent::__construct((string) $text);
    }

    public function code(): ?string
    {
        $code = $this->body['code'] ?? null;
        return is_string($code) ? $code : null;
    }
}
