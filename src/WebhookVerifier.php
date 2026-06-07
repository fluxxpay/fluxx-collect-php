<?php

declare(strict_types=1);

namespace Fluxx\Collect;

final class WebhookVerifier
{
    public static function sign(array $payload, string $secret): string
    {
        $json = json_encode(self::sortKeys($payload), JSON_UNESCAPED_SLASHES);
        return base64_encode(hash_hmac('sha256', $json, $secret, true));
    }

    public static function verify(array $payload, string $signature, string $secret): bool
    {
        if ($signature === '' || $secret === '') {
            return false;
        }
        $expected = self::sign($payload, $secret);
        return hash_equals($expected, $signature);
    }

    /** @param array<string, mixed> $data */
    private static function sortKeys(array $data): array
    {
        ksort($data);
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = self::sortKeys($value);
            }
        }
        return $data;
    }
}
