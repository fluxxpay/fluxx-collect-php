# fluxx/collect (PHP)

Client PHP pour l'API Collect FluxxPay (`2026-06`).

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

$result = $collect->createPayment([
    'reference' => 'ORDER-001',
    'amount' => 3000,
    'country' => 'BJ',
    'mode' => 'direct',
    'operator' => 'mtn',
    'customer' => ['phone' => '2290166000000'],
], 'ORDER-001');

if (($result['status'] ?? '') === 'awaiting_otp') {
    $collect->confirmPayment([
        'reference' => 'ORDER-001',
        'otp' => '123456',
    ]);
}

$status = $collect->getPayment('ORDER-001', sync: true);
```

Documentation : https://docs.fluxxpay.me/fr/api-reference/collect  
OpenAPI : https://cdn.fluxxpay.me/v2/collect/openapi.json

## Tests d'intégration (sandbox)

```bash
export FLUXX_COLLECT_INTEGRATION=1
export FLUXX_API_KEY=<uuid-clé-test>
export FLUXX_COLLECT_BASE_URL=https://api.fluxxpay.me/api/v1

composer test:integration
```
