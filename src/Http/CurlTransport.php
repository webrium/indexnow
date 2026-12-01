<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Http;

use Webrium\IndexNow\Exception\TransportException;

/**
 * Default transport, built on the cURL extension.
 */
final class CurlTransport implements Transport
{
    public function __construct(
        private readonly int $timeout = 10,
        private readonly int $connectTimeout = 5,
        private readonly string $userAgent = 'webrium-indexnow',
    ) {
    }

    public function send(Request $request): Response
    {
        if (!extension_loaded('curl')) {
            throw TransportException::missingExtension('curl');
        }

        $headers = [];

        $handle = curl_init($request->url);
        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $request->method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_USERAGENT => $this->userAgent,
            CURLOPT_HTTPHEADER => $this->formatHeaders($request->headers),
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$headers): int {
                if (str_starts_with($line, 'HTTP/')) {
                    $headers = []; // A new response started (for example after a redirect).
                } elseif (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $headers[strtolower(trim($name))] = trim($value);
                }

                return strlen($line);
            },
        ]);

        if ($request->body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $request->body);
        }

        $body = curl_exec($handle);

        if ($body === false) {
            throw TransportException::requestFailed($request->url, curl_error($handle));
        }

        return new Response((int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE), (string) $body, $headers);
    }

    /**
     * @param array<string, string> $headers
     *
     * @return list<string>
     */
    private function formatHeaders(array $headers): array
    {
        $lines = [];

        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }

        return $lines;
    }
}
