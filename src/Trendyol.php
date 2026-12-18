<?php

declare(strict_types=1);

namespace Pazaryeri;

/** Trendyol Partner API (apigw.trendyol.com/integration). */
final class Trendyol
{
    private Http $http;

    public function __construct(private string $sellerId, string $apiKey, string $apiSecret, bool $stage = false, ?callable $send = null)
    {
        $this->http = new Http(
            $stage ? 'https://stageapigw.trendyol.com/integration/' : 'https://apigw.trendyol.com/integration/',
            ['Authorization: Basic ' . base64_encode("$apiKey:$apiSecret"), "User-Agent: $sellerId - SelfIntegration"],
            $send,
        );
    }

    /** One page of approved products. Trendyol caps $size at 100. */
    public function products(int $page = 0, int $size = 100): array
    {
        return $this->http->request('GET', "product/sellers/{$this->sellerId}/products/approved?page=$page&size=$size");
    }

    /** Every approved product, page by page. */
    public function allProducts(): \Generator
    {
        for ($page = 0; ; $page++) {
            $r = $this->products($page);
            yield from $r['content'] ?? [];
            if ($page + 1 >= (int) ($r['totalPages'] ?? 0)) {
                return;
            }
        }
    }

    /**
     * Update stock and/or price. Items: ['barcode' => ..., 'quantity' => int, 'salePrice' => float, 'listPrice' => float];
     * send only the fields you want to change. Sent in batches of 1000; returns one response (with batchRequestId) per batch.
     */
    public function updatePriceAndInventory(array $items): array
    {
        return array_map(
            fn(array $chunk) => $this->http->request('POST', "inventory/sellers/{$this->sellerId}/products/price-and-inventory", ['items' => $chunk]),
            array_chunk($items, 1000),
        );
    }

    /** Result of an asynchronous update, by the batchRequestId it returned. */
    public function batchStatus(string $batchRequestId): array
    {
        return $this->http->request('GET', "product/sellers/{$this->sellerId}/products/batch-requests/$batchRequestId");
    }

    /** Order packages. $query e.g. ['startDate' => ms, 'endDate' => ms, 'status' => 'Created', 'page' => 0, 'size' => 200]. */
    public function orders(array $query = []): array
    {
        return $this->http->request('GET', "order/sellers/{$this->sellerId}/orders?" . http_build_query($query));
    }
}
