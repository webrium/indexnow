<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Exception;

use InvalidArgumentException;

/**
 * Thrown when an IndexNow key does not satisfy the protocol rules.
 */
final class InvalidKeyException extends InvalidArgumentException implements IndexNowException
{
    public static function invalidLength(int $length, int $min, int $max): self
    {
        return new self(sprintf(
            'An IndexNow key must be between %d and %d characters long, %d given.',
            $min,
            $max,
            $length,
        ));
    }

    public static function invalidCharacters(): self
    {
        return new self('An IndexNow key may only contain letters, digits and dashes.');
    }

    public static function invalidDirectory(string $directory): self
    {
        return new self(sprintf('The key file directory "%s" does not exist or is not writable.', $directory));
    }
}
