<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests;

use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Endpoint;
use Webrium\IndexNow\Exception\InvalidKeyException;
use Webrium\IndexNow\Exception\InvalidUrlException;
use Webrium\IndexNow\Exception\TransportException;
use Webrium\IndexNow\Http\Response;
use Webrium\IndexNow\IndexNow;
use Webrium\IndexNow\Key;
use Webrium\IndexNow\ResponseStatus;
use Webrium\IndexNow\Tests\Support\FakeTransport;

final class IndexNowTest extends TestCase
{
    private const KEY = 'abc123-DEF456';

    private FakeTransport $transport;

    protected function setUp(): void
    {
        $this->transport = new FakeTransport();
    }

    private function client(
        string $host = 'example.com',
        Endpoint|string $endpoint = Endpoint::IndexNow,
        ?string $keyLocation = null,
    ): IndexNow {
        return new IndexNow($host, self::KEY, $endpoint, $keyLocation, $this->transport);
    }

    public function testExposesItsConfiguration(): void
    {
        $client = $this->client('https://Example.com/');

        $this->assertSame('example.com', $client->host());
        $this->assertSame(self::KEY, $client->key()->value);
        $this->assertSame('https://api.indexnow.org/indexnow', $client->endpoint());
    }

    public function testAcceptsAKeyObjectAndACustomEndpoint(): void
    {
        $client = new IndexNow('example.com', new Key(self::KEY), 'https://search.test/indexnow', transport: $this->transport);

        $this->assertSame('https://search.test/indexnow', $client->endpoint());
    }

    public function testRejectsAnInvalidKey(): void
    {
        $this->expectException(InvalidKeyException::class);

        new IndexNow('example.com', 'short', transport: $this->transport);
    }

    public function testRejectsAnInvalidHost(): void
    {
        $this->expectException(InvalidUrlException::class);

        new IndexNow('', self::KEY, transport: $this->transport);
    }

    public function testSubmitsASingleUrl(): void
    {
        $result = $this->client()->submit('https://example.com/new-post');

        $request = $this->transport->lastRequest();
        $this->assertCount(1, $this->transport->requests);
        $this->assertSame('POST', $request->method);
        $this->assertSame('https://api.indexnow.org/indexnow', $request->url);
        $this->assertSame(
            ['host' => 'example.com', 'key' => self::KEY, 'urlList' => ['https://example.com/new-post']],
            $this->transport->payload(),
        );
        $this->assertTrue($result->isSuccessful());
        $this->assertSame(['https://example.com/new-post'], $result->urls);
    }

    public function testOmitsTheKeyLocationByDefault(): void
    {
        $this->client()->submit('https://example.com/a');

        $this->assertArrayNotHasKey('keyLocation', $this->transport->payload());
    }

    public function testSendsTheKeyLocationWhenConfigured(): void
    {
        $this->client(keyLocation: 'https://example.com/files/' . self::KEY . '.txt')->submit('https://example.com/a');

        $this->assertSame(
            'https://example.com/files/' . self::KEY . '.txt',
            $this->transport->payload()['keyLocation'],
        );
    }

    public function testSubmitsToTheConfiguredEndpoint(): void
    {
        $this->client(endpoint: Endpoint::Bing)->submit('https://example.com/a');

        $this->assertSame('https://www.bing.com/indexnow', $this->transport->lastRequest()->url);
    }

    public function testReturnsFailuresWithoutThrowing(): void
    {
        $this->transport->queue(new Response(403, 'invalid key'));

        $result = $this->client()->submit('https://example.com/a');

        $this->assertFalse($result->isSuccessful());
        $this->assertSame(ResponseStatus::Forbidden, $result->status);
        $this->assertSame('invalid key', $result->body);
    }

    public function testSubmitsManyUrlsInOneRequest(): void
    {
        $results = $this->client()->submitMany([
            'https://example.com/a',
            'https://example.com/b',
            'https://example.com/a',
        ]);

        $this->assertCount(1, $results);
        $this->assertCount(1, $this->transport->requests);
        $this->assertSame(
            ['https://example.com/a', 'https://example.com/b'],
            $this->transport->payload()['urlList'],
        );
    }

    public function testSplitsLargeSubmissionsIntoSeveralRequests(): void
    {
        $urls = array_map(static fn (int $i): string => "https://example.com/post-{$i}", range(1, 25000));

        $results = $this->client()->submitMany($urls);

        $this->assertCount(3, $results);
        $this->assertCount(3, $this->transport->requests);
        $this->assertCount(10000, $this->transport->payload(0)['urlList']);
        $this->assertCount(10000, $this->transport->payload(1)['urlList']);
        $this->assertCount(5000, $this->transport->payload(2)['urlList']);
        $this->assertCount(5000, $results[2]->urls);
    }

    public function testReportsEveryRequestOfABatch(): void
    {
        $this->transport->queue(new Response(200), new Response(429));
        $urls = array_map(static fn (int $i): string => "https://example.com/post-{$i}", range(1, 10001));

        $results = $this->client()->submitMany($urls);

        $this->assertTrue($results[0]->isSuccessful());
        $this->assertSame(ResponseStatus::TooManyRequests, $results[1]->status);
    }

    public function testSubmitManyValidatesEverythingBeforeSending(): void
    {
        try {
            $this->client()->submitMany(['https://example.com/a', 'https://other.com/b']);
            $this->fail('An InvalidUrlException was expected.');
        } catch (InvalidUrlException) {
            $this->assertSame([], $this->transport->requests);
        }
    }

    public function testSubmitManyRejectsAnEmptyList(): void
    {
        $this->expectException(InvalidUrlException::class);

        $this->client()->submitMany([]);
    }

    public function testBuildsTheDefaultKeyFileUrl(): void
    {
        $this->assertSame('https://example.com/' . self::KEY . '.txt', $this->client()->keyFileUrl());
    }

    public function testUsesTheCustomKeyLocationAsKeyFileUrl(): void
    {
        $client = $this->client(keyLocation: 'https://example.com/files/' . self::KEY . '.txt');

        $this->assertSame('https://example.com/files/' . self::KEY . '.txt', $client->keyFileUrl());
    }

    public function testVerifiesAServedKeyFile(): void
    {
        $this->transport->queue(new Response(200, self::KEY . "\n"));

        $this->assertTrue($this->client()->verifyKeyFile());
        $this->assertSame('GET', $this->transport->lastRequest()->method);
        $this->assertSame('https://example.com/' . self::KEY . '.txt', $this->transport->lastRequest()->url);
    }

    public function testDetectsAMissingKeyFile(): void
    {
        $this->transport->queue(new Response(404, 'Not found'));

        $this->assertFalse($this->client()->verifyKeyFile());
    }

    public function testDetectsAKeyFileWithTheWrongContent(): void
    {
        $this->transport->queue(new Response(200, '<html>Welcome</html>'));

        $this->assertFalse($this->client()->verifyKeyFile());
    }

    public function testRejectsUrlsOfAnotherHostBeforeSendingAnything(): void
    {
        try {
            $this->client()->submit('https://other.com/a');
            $this->fail('An InvalidUrlException was expected.');
        } catch (InvalidUrlException) {
            $this->assertSame([], $this->transport->requests);
        }
    }

    public function testPropagatesTransportErrors(): void
    {
        $this->transport->queue(TransportException::requestFailed('https://api.indexnow.org/indexnow', 'timeout'));

        $this->expectException(TransportException::class);

        $this->client()->submit('https://example.com/a');
    }
}
