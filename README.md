# fluxx/collect (PHP)

Client PHP pour l'API Collect FluxxPay v1.

## Installation

```bash
composer require fluxx/collect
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

Documentation : https://docs.fluxxpay.me/fr/api-reference/collect  
OpenAPI : https://cdn.fluxxpay.me/v1/collect/openapi.json

## Tests d'intégration (sandbox)

```bash
export FLUXX_COLLECT_INTEGRATION=1
export FLUXX_API_KEY=<uuid-clé-test>
export FLUXX_COLLECT_BASE_URL=https://api.fluxxpay.me/api/v1

composer test:integration
```
