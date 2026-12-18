<?php

declare(strict_types=1);

namespace Pazaryeri;

/** Hepsiburada Listing API (listing-external.hepsiburada.com). $user is your integrator username, sent as User-Agent. */
final class Hepsiburada
{
    private Http $http;

    public function __construct(private string $merchantId, string $secretKey, string $user, bool $test = false, ?callable $send = null)
    {
        $this->http = new Http(
            'https://listing-external' . ($test ? '-sit' : '') . '.hepsiburada.com/',
            ['Authorization: Basic ' . base64_encode("$merchantId:$secretKey"), "User-Agent: $user"],
            $send,
        );
    }

    /** One page of listings. */
    public function listings(int $offset = 0, int $limit = 1000): array
    {
        return $this->http->request('GET', "listings/merchantid/{$this->merchantId}?offset=$offset&limit=$limit");
    }

    /** Every listing, page by page. */
    public function allListings(): \Generator
    {
        for ($offset = 0; ; ) {
            $r = $this->listings($offset);
            $page = $r['listings'] ?? [];
            yield from $page;
            $offset += count($page);
            if (!$page || $offset >= (int) ($r['totalCount'] ?? 0)) {
                return;
            }
        }
    }

    /** Items: ['hepsiburadaSku' or 'merchantSku' => ..., 'availableStock' => int]. Sent in batches of 4000 (HB limit). */
    public function uploadStock(array $items): array
    {
        return $this->upload('stock-uploads', $items);
    }

    /** Items: ['hepsiburadaSku' or 'merchantSku' => ..., 'price' => float]. Sent in batches of 4000. */
    public function uploadPrice(array $items): array
    {
        return $this->upload('price-uploads', $items);
    }

    private function upload(string $kind, array $items): array
    {
        return array_map(
            fn(array $chunk) => $this->http->request('POST', "listings/merchantid/{$this->merchantId}/$kind", $chunk),
            array_chunk($items, 4000),
        );
    }
}
