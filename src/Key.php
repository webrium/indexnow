<?php

declare(strict_types=1);

namespace Webrium\IndexNow;

use Stringable;
use Webrium\IndexNow\Exception\InvalidKeyException;

/**
 * An IndexNow ownership key.
 *
 * A key is 8 to 128 characters long and may contain letters, digits and dashes.
 */
final class Key implements Stringable
{
    public const MIN_LENGTH = 8;
    public const MAX_LENGTH = 128;

    public readonly string $value;

    /**
     * @throws InvalidKeyException When the value breaks the protocol rules.
     */
    public function __construct(string $value)
    {
        $length = strlen($value);

        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw InvalidKeyException::invalidLength($length, self::MIN_LENGTH, self::MAX_LENGTH);
        }

        if (preg_match('/\A[a-zA-Z0-9-]+\z/', $value) !== 1) {
            throw InvalidKeyException::invalidCharacters();
        }

        $this->value = $value;
    }

    /**
     * Generates a random key (32 hexadecimal characters by default).
     *
     * @param int $length Number of characters, between 8 and 128.
     *
     * @throws InvalidKeyException When the requested length is out of range.
     */
    public static function generate(int $length = 32): self
    {
        if ($length < self::MIN_LENGTH || $length > self::MAX_LENGTH) {
            throw InvalidKeyException::invalidLength($length, self::MIN_LENGTH, self::MAX_LENGTH);
        }

        return new self(substr(bin2hex(random_bytes((int) ceil($length / 2))), 0, $length));
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
