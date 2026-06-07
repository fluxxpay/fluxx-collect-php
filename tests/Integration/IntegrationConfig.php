<?php

declare(strict_types=1);

namespace Fluxx\Collect\Tests\Integration;

final class IntegrationConfig
{
    public static function enabled(): bool
    {
        $flag = strtolower(trim((string) (getenv('FLUXX_COLLECT_INTEGRATION') ?: '')));
        return in_array($flag, ['1', 'true', 'yes'], true);
    }

    /** @return array{apiKey: string, baseUrl: string}|null */
    public static function load(): ?array
    {
        if (!self::enabled()) {
            return null;
        }

        $apiKey = trim((string) (getenv('FLUXX_API_KEY') ?: getenv('COLLECT_DEMO_API_KEY') ?: ''));
        if ($apiKey === '') {
            return null;
        }

        $baseUrl = trim((string) (getenv('FLUXX_COLLECT_BASE_URL') ?: getenv('COLLECT_API_BASE') ?: 'http://localhost:8000/api/v1'));
        $baseUrl = rtrim($baseUrl, '/');

        return ['apiKey' => $apiKey, 'baseUrl' => $baseUrl];
    }

    public static function uniqueReference(string $prefix): string
    {
        $suffix = (string) (int) (microtime(true) * 1000) . '-' . bin2hex(random_bytes(4));
        return substr("{$prefix}-{$suffix}", 0, 64);
    }
}
