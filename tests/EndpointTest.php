<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests;

use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Endpoint;

final class EndpointTest extends TestCase
{
    public function testGenericEndpointUrl(): void
    {
        $this->assertSame('https://api.indexnow.org/indexnow', Endpoint::IndexNow->url());
    }

    public function testAllEndpointsUseHttpsAndTheIndexNowPath(): void
    {
        foreach (Endpoint::cases() as $endpoint) {
            $this->assertStringStartsWith('https://', $endpoint->url(), $endpoint->name);
            $this->assertStringEndsWith('/indexnow', $endpoint->url(), $endpoint->name);
        }
    }

    public function testEndpointUrlsAreUnique(): void
    {
        $urls = array_map(static fn (Endpoint $e): string => $e->url(), Endpoint::cases());

        $this->assertSame($urls, array_values(array_unique($urls)));
    }
}
