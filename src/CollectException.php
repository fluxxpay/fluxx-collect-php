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
        $text = $message ?? self::extractMessage($body) ?? "Erreur API Collect (HTTP {$status})";
        parent::__construct((string) $text);
    }

    private static function extractMessage(array $body): ?string
    {
        $error = $body['error'] ?? null;
        if (is_array($error) && isset($error['message']) && is_string($error['message'])) {
            return $error['message'];
        }
        if (is_string($error)) {
            return $error;
        }
        if (isset($body['detail']) && is_string($body['detail'])) {
            return $body['detail'];
        }
        return null;
    }

    public function code(): ?string
    {
        $error = $this->body['error'] ?? null;
        if (is_array($error) && isset($error['code']) && is_string($error['code'])) {
            return $error['code'];
        }
        $code = $this->body['code'] ?? null;
        return is_string($code) ? $code : null;
    }
}
