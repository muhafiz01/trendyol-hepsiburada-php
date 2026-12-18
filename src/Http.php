<?php

declare(strict_types=1);

namespace Pazaryeri;

/** Shared JSON-over-HTTP client. $send can replace cURL (tests, custom HTTP stacks). */
final class Http
{
    /** @var callable(string, string, array<int,string>, ?string): array{0:int,1:string} */
    private $send;

    /** @param array<int,string> $headers */
    public function __construct(private string $base, private array $headers, ?callable $send = null)
    {
        $this->send = $send ?? self::curl(...);
    }

    public function request(string $method, string $path, ?array $body = null): array
    {
        $json = $body === null ? null : json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        [$status, $res] = ($this->send)($method, $this->base . $path, $this->headers, $json);
        if ($status < 200 || $status >= 300) {
            throw new ApiException("$method $path -> HTTP $status " . substr($res, 0, 300), $status, $res);
        }
        return $res === '' ? [] : (json_decode($res, true) ?? []);
    }

    /** @return array{0:int,1:string} */
    private static function curl(string $method, string $url, array $headers, ?string $body): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => [...$headers, 'Accept: application/json', 'Content-Type: application/json'],
        ] + ($body === null ? [] : [CURLOPT_POSTFIELDS => $body]));
        $res = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($res === false) {
            throw new ApiException("$method $url -> $err", 0, '');
        }
        return [$status, (string) $res];
    }
}
