<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Exception\InvalidUrlException;
use Webrium\IndexNow\UrlList;

final class UrlListTest extends TestCase
{
    #[DataProvider('hosts')]
    public function testNormalizesHosts(string $input, string $expected): void
    {
        $this->assertSame($expected, UrlList::normalizeHost($input));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function hosts(): array
    {
        return [
            'bare host' => ['example.com', 'example.com'],
            'upper case' => ['Example.COM', 'example.com'],
            'full url' => ['https://example.com/some/path?x=1', 'example.com'],
            'with port' => ['example.com:8080', 'example.com'],
            'with whitespace' => ['  www.example.com ', 'www.example.com'],
        ];
    }

    public function testRejectsAnEmptyHost(): void
    {
        $this->expectException(InvalidUrlException::class);

        UrlList::normalizeHost('   ');
    }

    public function testPreparesValidUrls(): void
    {
        $urls = UrlList::prepare(['https://example.com/a', ' http://EXAMPLE.com/b '], 'example.com');

        $this->assertSame(['https://example.com/a', 'http://EXAMPLE.com/b'], $urls);
    }

    public function testRemovesDuplicatesAndKeepsTheOrder(): void
    {
        $urls = UrlList::prepare(
            ['https://example.com/b', 'https://example.com/a', 'https://example.com/b'],
            'example.com',
        );

        $this->assertSame(['https://example.com/b', 'https://example.com/a'], $urls);
    }

    public function testAcceptsAnyIterable(): void
    {
        $generator = (static function (): \Generator {
            yield 'https://example.com/a';
            yield 'https://example.com/b';
        })();

        $this->assertSame(
            ['https://example.com/a', 'https://example.com/b'],
            UrlList::prepare($generator, 'example.com'),
        );
    }

    public function testEncodesSpacesAndNonAsciiCharacters(): void
    {
        // U+0633 (an Arabic-script letter), a space and U+00E9 written as escapes.
        $urls = UrlList::prepare(["https://example.com/blog/\u{0633}\u{0644} post?q=\u{e9}"], 'example.com');

        $this->assertSame(['https://example.com/blog/%D8%B3%D9%84%20post?q=%C3%A9'], $urls);
    }

    public function testDoesNotEncodeAnAlreadyEncodedUrlTwice(): void
    {
        $url = 'https://example.com/%D8%B3?q=a%20b';

        $this->assertSame([$url], UrlList::prepare([$url], 'example.com'));
    }

    #[DataProvider('malformedUrls')]
    public function testRejectsMalformedUrls(string $url): void
    {
        $this->expectException(InvalidUrlException::class);

        UrlList::prepare([$url], 'example.com');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function malformedUrls(): array
    {
        return [
            'empty' => [''],
            'relative' => ['/blog/post'],
            'no scheme' => ['example.com/blog'],
            'ftp' => ['ftp://example.com/file'],
            'javascript' => ['javascript:alert(1)'],
        ];
    }

    public function testRejectsUrlsOfAnotherHost(): void
    {
        $this->expectException(InvalidUrlException::class);
        $this->expectExceptionMessage('does not belong to the host');

        UrlList::prepare(['https://example.com/a', 'https://other.com/b'], 'example.com');
    }

    public function testRejectsSubdomains(): void
    {
        $this->expectException(InvalidUrlException::class);

        UrlList::prepare(['https://blog.example.com/a'], 'example.com');
    }

    public function testRejectsAnEmptyList(): void
    {
        $this->expectException(InvalidUrlException::class);
        $this->expectExceptionMessage('At least one URL');

        UrlList::prepare([], 'example.com');
    }

    public function testChunksTheList(): void
    {
        $urls = array_map(static fn (int $i): string => "https://example.com/{$i}", range(1, 5));

        $chunks = UrlList::chunk($urls, 2);

        $this->assertCount(3, $chunks);
        $this->assertSame(['https://example.com/5'], $chunks[2]);
    }

    public function testChunkSizeIsCappedAtTheProtocolLimit(): void
    {
        $urls = array_map(static fn (int $i): string => "https://example.com/{$i}", range(1, 10001));

        $chunks = UrlList::chunk($urls, 50000);

        $this->assertCount(2, $chunks);
        $this->assertCount(10000, $chunks[0]);
        $this->assertCount(1, $chunks[1]);
    }

    public function testChunkSizeHasAMinimumOfOne(): void
    {
        $this->assertCount(2, UrlList::chunk(['a', 'b'], 0));
    }
}
