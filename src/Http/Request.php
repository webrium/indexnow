<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Http;

use JsonException;

/**
 * A minimal, immutable HTTP request.
 */
final class Request
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly string $method,
        public readonly string $url,
        public readonly array $headers = [],
        public readonly ?string $body = null,
    ) {
    }

    public static function get(string $url): self
    {
        return new self('GET', $url);
    }

    /**
     * Creates a POST request with a JSON encoded body.
     *
     * @param array<string, mixed> $payload
     *
     * @throws JsonException When the payload cannot be encoded.
     */
    public static function postJson(string $url, array $payload): self
    {
        return new self(
            'POST',
            $url,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        );
    }
}
