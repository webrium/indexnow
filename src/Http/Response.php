<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Http;

/**
 * A minimal, immutable HTTP response.
 */
final class Response
{
    /**
     * @param array<string, string> $headers Header names are lower-cased.
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $body = '',
        public readonly array $headers = [],
    ) {
    }

    public function isSuccessful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
}
