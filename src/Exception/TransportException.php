<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Exception;

use RuntimeException;
use Throwable;

/**
 * Thrown when an HTTP request could not be completed (network failure, timeout, ...).
 */
final class TransportException extends RuntimeException implements IndexNowException
{
    public static function requestFailed(string $url, string $reason, ?Throwable $previous = null): self
    {
        return new self(sprintf('The request to "%s" failed: %s', $url, $reason), 0, $previous);
    }

    public static function missingExtension(string $extension): self
    {
        return new self(sprintf('The "%s" PHP extension is required by this transport.', $extension));
    }
}
