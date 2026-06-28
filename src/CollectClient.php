<?php

declare(strict_types=1);

namespace Fluxx\Collect;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;

final class CollectClient
{
    private const DEFAULT_BASE = 'https://api.fluxxpay.me/api/v1';

    private Client $http;
    private int $maxRetries;

    public function __construct(
        private readonly string $apiKey,
        ?string $baseUrl = null,
        int $maxRetries = 2,
        ?Client $httpClient = null,
    ) {
        $key = trim($this->apiKey);
        if ($key === '') {
            throw new \InvalidArgumentException('apiKey requis');
        }
        $this->apiKey = $key;
        $this->maxRetries = max(0, $maxRetries);
        $root = rtrim($baseUrl ?? self::DEFAULT_BASE, '/');

        $this->http = $httpClient ?? new Client([
            'base_uri' => $root . '/',
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
                'X-API-Key' => $this->apiKey,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    public function getOperators(): array
    {
        return $this->request('GET', 'collect/payments/operators/');
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function createPayment(array $body, ?string $idempotencyKey = null): array
    {
        $headers = [];
        if ($idempotencyKey !== null && $idempotencyKey !== '') {
            $headers['Idempotency-Key'] = $idempotencyKey;
        }
        return $this->request('POST', 'collect/payments/', $body, $headers);
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function confirmPayment(array $body): array
    {
        $reference = (string) ($body['reference'] ?? '');
        if ($reference === '') {
            throw new \InvalidArgumentException('reference requis');
        }
        return $this->request(
            'POST',
            'collect/payments/' . rawurlencode($reference) . '/confirm/',
            ['otp' => $body['otp'] ?? ''],
        );
    }

    /** @return array<string, mixed> */
    public function getPayment(string $reference, bool $sync = false): array
    {
        $path = 'collect/payments/' . rawurlencode($reference) . '/';
        if ($sync) {
            $path .= '?sync=true';
        }
        return $this->request('GET', $path);
    }

    /** @return array<string, mixed> */
    public function cancelPayment(string $reference): array
    {
        return $this->request(
            'POST',
            'collect/payments/' . rawurlencode($reference) . '/cancel/',
        );
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function refundPayment(string $reference, array $body = []): array
    {
        return $this->request(
            'POST',
            'collect/payments/' . rawurlencode($reference) . '/refunds/',
            $body,
        );
    }

    /** @return array<string, mixed> */
    public function payHostedSandbox(string $reference): array
    {
        return $this->request(
            'POST',
            'collect/payments/' . rawurlencode($reference) . '/pay/',
        );
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, string> $extraHeaders
     * @return array<string, mixed>
     */
    private function request(
        string $method,
        string $path,
        ?array $json = null,
        array $extraHeaders = [],
    ): array {
        $retryable = [429, 502, 503, 504];
        $last = null;

        for ($attempt = 0; $attempt <= $this->maxRetries; $attempt++) {
            $options = ['headers' => $extraHeaders];
            if ($json !== null) {
                $options['json'] = $json;
            }

            try {
                $response = $this->http->request($method, $path, $options);
                $status = $response->getStatusCode();
                $decoded = json_decode((string) $response->getBody(), true);
                $payload = is_array($decoded) ? $decoded : [];

                if ($status < 200 || $status >= 300) {
                    if (in_array($status, $retryable, true) && $attempt < $this->maxRetries) {
                        usleep(500_000 * ($attempt + 1));
                        continue;
                    }
                    throw new CollectException($status, $payload);
                }

                return $payload;
            } catch (CollectException $e) {
                throw $e;
            } catch (GuzzleException $e) {
                $last = $e;
                if ($attempt < $this->maxRetries) {
                    usleep(500_000 * ($attempt + 1));
                    continue;
                }
            }
        }

        $message = $last?->getMessage() ?? 'Requête échouée';
        throw new CollectException(0, ['error' => $message], $message);
    }
}
