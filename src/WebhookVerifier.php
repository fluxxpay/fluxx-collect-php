<?php

declare(strict_types=1);

namespace Fluxx\Collect;

final class WebhookVerifier
{
    public static function verify(
        string $rawBody,
        string $signatureHeader,
        string $secret,
        int $maxSkewSec = 300,
    ): bool {
        if ($signatureHeader === '' || $secret === '') {
            return false;
        }

        $timestamp = '';
        $signature = '';
        foreach (explode(',', $signatureHeader) as $piece) {
            if (!str_contains($piece, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $piece, 2);
            $key = trim($key);
            $value = trim($value);
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signature = $value;
            }
        }

        if ($timestamp === '' || $signature === '' || !ctype_digit($timestamp)) {
            return false;
        }

        $skew = abs(time() - (int) $timestamp);
        if ($skew > $maxSkewSec) {
            return false;
        }

        $signed = $timestamp . '.' . $rawBody;
        $expected = hash_hmac('sha256', $signed, $secret);

        return hash_equals($expected, $signature);
    }
}
