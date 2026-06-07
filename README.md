# fluxx/collect (PHP)

Client PHP pour l'API Collect FluxxPay v1.

## Installation

```bash
composer require fluxx/collect
```

Depuis le monorepo :

```json
{
  "repositories": [
    { "type": "path", "url": "../fluxx-collect-php" }
  ],
  "require": {
    "fluxx/collect": "@dev"
  }
}
```

## Exemple

```php
use Fluxx\Collect\CollectClient;
use Fluxx\Collect\CollectException;

$collect = new CollectClient(getenv('FLUXX_API_KEY'));

$catalog = $collect->getOperators();

$result = $collect->createMobileMoney([
    'amount' => 10_000,
    'phone' => '2290166000000',
    'country' => 'BJ',
    'operator' => 'mtn',
    'reference' => 'ORDER-001',
], 'ORDER-001');

if (($result['status'] ?? '') === 'AWAITING_OTP') {
    $collect->confirmMobileMoney([
        'reference' => 'ORDER-001',
        'otp' => '123456',
    ]);
}

$status = $collect->getMobileMoneyStatus('ORDER-001', sync: true);
```

OpenAPI : https://cdn.fluxxpay.me/v1/collect/openapi.json
