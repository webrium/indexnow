<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Exception;

use InvalidArgumentException;

/**
 * Thrown when a URL cannot be submitted to IndexNow.
 */
final class InvalidUrlException extends InvalidArgumentException implements IndexNowException
{
    public static function malformed(string $url): self
    {
        return new self(sprintf('"%s" is not a valid absolute http(s) URL.', $url));
    }

    public static function hostMismatch(string $url, string $expectedHost): self
    {
        return new self(sprintf('The URL "%s" does not belong to the host "%s".', $url, $expectedHost));
    }

    public static function emptyList(): self
    {
        return new self('At least one URL is required.');
    }

    public static function invalidHost(string $host): self
    {
        return new self(sprintf('"%s" is not a valid host name.', $host));
    }
}
