<?php

declare(strict_types=1);

namespace Fluxx\Collect\Tests\Integration;

use Fluxx\Collect\CollectClient;
use PHPUnit\Framework\TestCase;

final class SandboxTest extends TestCase
{
    private static ?array $config = null;
    private static ?CollectClient $client = null;

    public static function setUpBeforeClass(): void
    {
        self::$config = IntegrationConfig::load();
        if (self::$config === null) {
            return;
        }

        self::$client = new CollectClient(
            self::$config['apiKey'],
            self::$config['baseUrl'],
            maxRetries: 0,
        );
    }

    protected function setUp(): void
    {
        if (self::$config === null) {
            $this->markTestSkipped(
                'Intégration désactivée. Définir FLUXX_COLLECT_INTEGRATION=1 et FLUXX_API_KEY.',
            );
        }
    }

    public function testGetOperatorsCatalog(): void
    {
        $catalog = self::$client->getOperators();

        $this->assertIsString($catalog['api_version'] ?? null);
        $this->assertIsArray($catalog['countries'] ?? null);

        $bj = null;
        foreach ($catalog['countries'] as $country) {
            if (($country['code'] ?? '') === 'BJ') {
                $bj = $country;
                break;
            }
        }
        $this->assertNotNull($bj);

        $slugs = array_column($bj['operators'], 'slug');
        $this->assertContains('mtn', $slugs);
        $this->assertContains('coris', $slugs);

        foreach ($bj['operators'] as $operator) {
            if (($operator['slug'] ?? '') === 'coris') {
                $this->assertTrue($operator['requires_otp'] ?? false);
            }
        }
    }

    public function testMtnSandboxCompletedAndStatus(): void
    {
        $reference = IntegrationConfig::uniqueReference('SDK-PHP-MTN');

        $created = self::$client->createPayment([
            'reference' => $reference,
            'amount' => 3000,
            'country' => 'BJ',
            'mode' => 'direct',
            'operator' => 'mtn',
            'customer' => ['phone' => '2290166000000'],
        ], $reference);

        $this->assertSame($reference, $created['reference'] ?? null);
        $this->assertSame('completed', $created['status'] ?? null);
        $this->assertSame('test', $created['environment'] ?? null);
        $this->assertTrue($created['sandbox'] ?? false);

        $status = self::$client->getPayment($reference);
        $this->assertSame($reference, $status['reference'] ?? null);
        $this->assertSame('completed', $status['status'] ?? null);
    }

    public function testCorisOtpSandboxFlow(): void
    {
        $reference = IntegrationConfig::uniqueReference('SDK-PHP-CORIS');

        $initiated = self::$client->createPayment([
            'reference' => $reference,
            'amount' => 3000,
            'country' => 'BJ',
            'mode' => 'direct',
            'operator' => 'coris',
            'customer' => ['phone' => '2290166000000'],
        ]);

        $this->assertSame('awaiting_otp', $initiated['status'] ?? null);

        $confirmed = self::$client->confirmPayment([
            'reference' => $reference,
            'otp' => '123456',
        ]);

        $this->assertSame('completed', $confirmed['status'] ?? null);
        $this->assertSame($reference, $confirmed['reference'] ?? null);

        $status = self::$client->getPayment($reference);
        $this->assertSame('completed', $status['status'] ?? null);
    }

    public function testSandboxIdempotentReplay(): void
    {
        $reference = IntegrationConfig::uniqueReference('SDK-PHP-IDEM');

        $first = self::$client->createPayment([
            'reference' => $reference,
            'amount' => 3000,
            'country' => 'BJ',
            'mode' => 'direct',
            'operator' => 'mtn',
            'customer' => ['phone' => '2290166000000'],
        ]);

        $this->assertSame('completed', $first['status'] ?? null);
        $this->assertNotTrue($first['idempotent_replay'] ?? false);

        $replay = self::$client->createPayment([
            'reference' => $reference,
            'amount' => 3000,
            'country' => 'BJ',
            'mode' => 'direct',
            'operator' => 'mtn',
            'customer' => ['phone' => '2290166000000'],
        ]);

        $this->assertSame($reference, $replay['reference'] ?? null);
        $this->assertTrue($replay['idempotent_replay'] ?? false);
        $this->assertSame('completed', $replay['status'] ?? null);
    }
}
