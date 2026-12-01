<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Exception\InvalidKeyException;
use Webrium\IndexNow\Key;

final class KeyTest extends TestCase
{
    public function testAcceptsAValidKey(): void
    {
        $key = new Key('abc123-DEF456');

        $this->assertSame('abc123-DEF456', $key->value);
        $this->assertSame('abc123-DEF456', (string) $key);
    }

    public function testAcceptsBoundaryLengths(): void
    {
        $this->assertSame(8, strlen((new Key(str_repeat('a', 8)))->value));
        $this->assertSame(128, strlen((new Key(str_repeat('a', 128)))->value));
    }

    public function testGeneratesA32CharacterKeyByDefault(): void
    {
        $key = Key::generate();

        $this->assertSame(32, strlen($key->value));
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{32}\z/', $key->value);
    }

    #[DataProvider('generatedLengths')]
    public function testGeneratesKeysOfTheRequestedLength(int $length): void
    {
        $this->assertSame($length, strlen(Key::generate($length)->value));
    }

    /**
     * @return array<string, array{int}>
     */
    public static function generatedLengths(): array
    {
        return ['minimum' => [8], 'odd' => [33], 'maximum' => [128]];
    }

    public function testGeneratedKeysAreDifferent(): void
    {
        $this->assertNotSame(Key::generate()->value, Key::generate()->value);
    }

    #[DataProvider('invalidGeneratedLengths')]
    public function testRejectsInvalidGeneratedLengths(int $length): void
    {
        $this->expectException(InvalidKeyException::class);

        Key::generate($length);
    }

    /**
     * @return array<string, array{int}>
     */
    public static function invalidGeneratedLengths(): array
    {
        return ['too short' => [7], 'too long' => [129], 'negative' => [-1]];
    }

    #[DataProvider('invalidKeys')]
    public function testRejectsInvalidKeys(string $value): void
    {
        $this->expectException(InvalidKeyException::class);

        new Key($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidKeys(): array
    {
        return [
            'empty' => [''],
            'too short' => [str_repeat('a', 7)],
            'too long' => [str_repeat('a', 129)],
            'space' => ['abcd efgh'],
            'underscore' => ['abcd_efgh'],
            'dot' => ['abcd.efgh'],
            'slash' => ['abcd/efgh'],
            'non ascii' => ['abcdéfgh12'],
            'trailing newline' => ["abcdefgh12\n"],
        ];
    }
}
