<?php

declare(strict_types=1);

namespace Pazaryeri;

/** Network error (status 0) or non-2xx response. $body holds the raw response. */
final class ApiException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status, public readonly string $body)
    {
        parent::__construct($message, $status);
    }
}
