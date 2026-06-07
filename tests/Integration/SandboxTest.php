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

        $created = self::$client->createMobileMoney([
            'amount' => 10_000,
            'phone' => '2290166000000',
            'country' => 'BJ',
            'operator' => 'mtn',
            'reference' => $reference,
        ], $reference);

        $this->assertSame($reference, $created['reference'] ?? null);
        $this->assertSame('COMPLETED', $created['status'] ?? null);
        $this->assertSame('test', $created['environment'] ?? null);
        $this->assertTrue($created['sandbox'] ?? false);

        $status = self::$client->getMobileMoneyStatus($reference);
        $this->assertSame($reference, $status['reference'] ?? null);
        $this->assertSame('COMPLETED', $status['status'] ?? null);
    }

    public function testCorisOtpSandboxFlow(): void
    {
        $reference = IntegrationConfig::uniqueReference('SDK-PHP-CORIS');

        $initiated = self::$client->createMobileMoney([
            'amount' => 10_000,
            'phone' => '2290166000000',
            'country' => 'BJ',
            'operator' => 'coris',
            'reference' => $reference,
        ]);

        $this->assertSame('AWAITING_OTP', $initiated['status'] ?? null);
        $this->assertSame('confirm', $initiated['next_action'] ?? null);

        $confirmed = self::$client->confirmMobileMoney([
            'reference' => $reference,
            'otp' => '123456',
        ]);

        $this->assertSame('COMPLETED', $confirmed['status'] ?? null);
        $this->assertSame($reference, $confirmed['reference'] ?? null);

        $status = self::$client->getMobileMoneyStatus($reference);
        $this->assertSame('COMPLETED', $status['status'] ?? null);
    }

    public function testSandboxIdempotentReplay(): void
    {
        $reference = IntegrationConfig::uniqueReference('SDK-PHP-IDEM');

        $first = self::$client->createMobileMoney([
            'amount' => 10_000,
            'phone' => '2290166000000',
            'country' => 'BJ',
            'operator' => 'mtn',
            'reference' => $reference,
        ]);

        $this->assertSame('COMPLETED', $first['status'] ?? null);
        $this->assertNotTrue($first['idempotent_replay'] ?? false);

        $replay = self::$client->createMobileMoney([
            'amount' => 10_000,
            'phone' => '2290166000000',
            'country' => 'BJ',
            'operator' => 'mtn',
            'reference' => $reference,
        ]);

        $this->assertSame($reference, $replay['reference'] ?? null);
        $this->assertTrue($replay['idempotent_replay'] ?? false);
        $this->assertSame('COMPLETED', $replay['status'] ?? null);
    }
}
