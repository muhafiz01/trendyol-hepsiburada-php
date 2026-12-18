<?php

// Run: php -d zend.assertions=1 -d assert.exception=1 tests/test.php  (no network, no Composer needed)
declare(strict_types=1);

foreach (glob(__DIR__ . '/../src/*.php') as $f) {
    require_once $f;
}

use Pazaryeri\{ApiException, Hepsiburada, Trendyol};

$log = [];
$fake = function (array $replies) use (&$log): callable {
    return function (string $method, string $url, array $headers, ?string $body) use (&$log, &$replies): array {
        $log[] = compact('method', 'url', 'headers', 'body');
        return array_shift($replies) ?? [200, '{}'];
    };
};

// Trendyol: URL, auth, User-Agent
$ty = new Trendyol('123', 'k', 's', false, $fake([[200, '{"content":[{"id":1}],"totalPages":2}'], [200, '{"content":[{"id":2}],"totalPages":2}']]));
assert(array_column(iterator_to_array($ty->allProducts(), false), 'id') === [1, 2]);
assert($log[0]['url'] === 'https://apigw.trendyol.com/integration/product/sellers/123/products/approved?page=0&size=100');
assert(in_array('Authorization: Basic ' . base64_encode('k:s'), $log[0]['headers'], true));
assert(in_array('User-Agent: 123 - SelfIntegration', $log[0]['headers'], true));
assert(count($log) === 2);

// Trendyol: 1001 items -> 2 batches
$log = [];
$ty = new Trendyol('123', 'k', 's', true, $fake([]));
$ty->updatePriceAndInventory(array_fill(0, 1001, ['barcode' => 'B', 'quantity' => 1]));
assert(count($log) === 2 && str_starts_with($log[0]['url'], 'https://stageapigw.trendyol.com/'));
assert(count(json_decode($log[1]['body'], true)['items']) === 1);

// Errors carry status and body
$ty = new Trendyol('123', 'k', 's', false, $fake([[401, 'denied']]));
try {
    $ty->orders(['status' => 'Created']);
    assert(false, 'should throw');
} catch (ApiException $e) {
    assert($e->status === 401 && $e->body === 'denied');
}

// Hepsiburada: paging by offset, stops at totalCount
$log = [];
$hb = new Hepsiburada('m1', 'sec', 'dev_user', false, $fake([[200, '{"listings":[{"a":1},{"a":2}],"totalCount":3}'], [200, '{"listings":[{"a":3}],"totalCount":3}']]));
assert(count(iterator_to_array($hb->allListings(), false)) === 3);
assert(str_ends_with($log[1]['url'], 'listings/merchantid/m1?offset=2&limit=1000'));
assert(in_array('User-Agent: dev_user', $log[0]['headers'], true));

// Hepsiburada: 4001 stock items -> 2 batches, body is a plain array
$log = [];
$hb = new Hepsiburada('m1', 'sec', 'dev_user', true, $fake([]));
$hb->uploadStock(array_fill(0, 4001, ['hepsiburadaSku' => 'X', 'availableStock' => 5]));
assert(count($log) === 2 && str_starts_with($log[0]['url'], 'https://listing-external-sit.hepsiburada.com/listings/merchantid/m1/stock-uploads'));
assert(json_decode($log[1]['body'], true) === [['hepsiburadaSku' => 'X', 'availableStock' => 5]]);

echo "OK\n";
