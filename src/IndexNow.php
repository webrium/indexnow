<?php

declare(strict_types=1);

namespace Webrium\IndexNow;

use Webrium\IndexNow\Exception\InvalidKeyException;
use Webrium\IndexNow\Exception\InvalidUrlException;
use Webrium\IndexNow\Exception\TransportException;
use Webrium\IndexNow\Http\CurlTransport;
use Webrium\IndexNow\Http\Request;
use Webrium\IndexNow\Http\Transport;

/**
 * Client for the IndexNow protocol (https://www.indexnow.org).
 *
 * ```php
 * $indexNow = new IndexNow('example.com', Key::generate());
 * $indexNow->submit('https://example.com/new-post')->throwIfFailed();
 * ```
 */
final class IndexNow
{
    private readonly string $host;
    private readonly Key $key;
    private readonly string $endpoint;
    private readonly Transport $transport;

    /**
     * @param string               $host        Host of your site, for example "example.com". A full URL is also accepted.
     * @param Key|string           $key         The ownership key. Its verification file must be served by your site.
     * @param Endpoint|string      $endpoint    Search engine endpoint, an {@see Endpoint} case or a custom URL.
     * @param string|null          $keyLocation Public URL of the key file when it is not in the web root.
     * @param Transport|null       $transport   HTTP transport; defaults to {@see CurlTransport}.
     *
     * @throws InvalidKeyException When the key is invalid.
     * @throws InvalidUrlException When the host is invalid.
     */
    public function __construct(
        string $host,
        Key|string $key,
        Endpoint|string $endpoint = Endpoint::IndexNow,
        private readonly ?string $keyLocation = null,
        ?Transport $transport = null,
    ) {
        $this->host = UrlList::normalizeHost($host);
        $this->key = $key instanceof Key ? $key : new Key($key);
        $this->endpoint = $endpoint instanceof Endpoint ? $endpoint->url() : $endpoint;
        $this->transport = $transport ?? new CurlTransport();
    }

    /**
     * Submits a single URL.
     *
     * @throws InvalidUrlException  When the URL is malformed or belongs to another host.
     * @throws TransportException   When the request could not be completed.
     */
    public function submit(string $url): SubmissionResult
    {
        return $this->send(UrlList::prepare([$url], $this->host));
    }

    /**
     * Submits any number of URLs, splitting them into requests of at most 10,000 URLs.
     *
     * Duplicates are removed. Validation happens before the first request, so an invalid
     * URL never results in a partial submission.
     *
     * @param iterable<string> $urls
     *
     * @return list<SubmissionResult> One result per request that was sent.
     *
     * @throws InvalidUrlException When a URL is malformed or belongs to another host, or the list is empty.
     * @throws TransportException  When a request could not be completed.
     */
    public function submitMany(iterable $urls): array
    {
        $results = [];

        foreach (UrlList::chunk(UrlList::prepare($urls, $this->host)) as $chunk) {
            $results[] = $this->send($chunk);
        }

        return $results;
    }

    /**
     * URL where search engines are expected to find the key file.
     */
    public function keyFileUrl(): string
    {
        return $this->keyLocation ?? $this->key->locationFor($this->host);
    }

    /**
     * Checks that your site serves the key file with the expected content.
     *
     * Run it once after deployment to catch a missing or misplaced file before search
     * engines reject your submissions with HTTP 403.
     *
     * @throws TransportException When the key file could not be requested.
     */
    public function verifyKeyFile(): bool
    {
        $response = $this->transport->send(Request::get($this->keyFileUrl()));

        return $response->statusCode === 200 && trim($response->body) === $this->key->value;
    }

    public function host(): string
    {
        return $this->host;
    }

    public function key(): Key
    {
        return $this->key;
    }

    public function endpoint(): string
    {
        return $this->endpoint;
    }

    /**
     * @param list<string> $urls Already validated URLs.
     *
     * @throws TransportException When the request could not be completed.
     */
    private function send(array $urls): SubmissionResult
    {
        $payload = [
            'host' => $this->host,
            'key' => $this->key->value,
            'urlList' => $urls,
        ];

        if ($this->keyLocation !== null) {
            $payload['keyLocation'] = $this->keyLocation;
        }

        $response = $this->transport->send(Request::postJson($this->endpoint, $payload));

        return new SubmissionResult($this->endpoint, $response->statusCode, $urls, $response->body);
    }
}
