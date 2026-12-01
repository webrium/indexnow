<?php

declare(strict_types=1);

namespace Webrium\IndexNow;

use Webrium\IndexNow\Exception\InvalidUrlException;

/**
 * Validates and normalizes the URLs of a submission.
 */
final class UrlList
{
    /**
     * Maximum number of URLs accepted by a single IndexNow request.
     */
    public const MAX_PER_REQUEST = 10000;

    /**
     * Reduces a host or a full URL to a bare, lower-cased host name.
     *
     * "https://Example.com:8080/path" becomes "example.com".
     *
     * @throws InvalidUrlException When no host name can be extracted.
     */
    public static function normalizeHost(string $host): string
    {
        $host = trim($host);
        $parsed = parse_url(str_contains($host, '://') ? $host : '//' . $host, PHP_URL_HOST);

        if (!is_string($parsed) || $parsed === '') {
            throw InvalidUrlException::invalidHost($host);
        }

        return strtolower($parsed);
    }

    /**
     * Validates URLs against the host, percent-encodes unsafe characters and removes duplicates.
     *
     * @param iterable<string> $urls
     *
     * @return list<string>
     *
     * @throws InvalidUrlException When a URL is malformed or belongs to another host, or the list is empty.
     */
    public static function prepare(iterable $urls, string $host): array
    {
        $prepared = [];

        foreach ($urls as $url) {
            $url = self::encode(trim($url));
            $parts = parse_url($url);

            if (
                $parts === false
                || !isset($parts['scheme'], $parts['host'])
                || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            ) {
                throw InvalidUrlException::malformed($url);
            }

            if (strtolower($parts['host']) !== $host) {
                throw InvalidUrlException::hostMismatch($url, $host);
            }

            $prepared[$url] = $url; // The key removes duplicates and keeps the original order.
        }

        if ($prepared === []) {
            throw InvalidUrlException::emptyList();
        }

        return array_values($prepared);
    }

    /**
     * Splits a list into chunks that respect the per-request limit.
     *
     * @param list<string> $urls
     *
     * @return list<list<string>>
     */
    public static function chunk(array $urls, int $size = self::MAX_PER_REQUEST): array
    {
        return array_chunk($urls, max(1, min($size, self::MAX_PER_REQUEST)));
    }

    /**
     * Percent-encodes spaces, control characters and non-ASCII bytes (for example Persian or Arabic slugs).
     */
    private static function encode(string $url): string
    {
        return (string) preg_replace_callback(
            '/[^\x21-\x7E]/',
            static fn (array $match): string => rawurlencode($match[0]),
            $url,
        );
    }
}
