<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests\Http;

use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Http\Request;

final class RequestTest extends TestCase
{
    public function testBuildsAGetRequest(): void
    {
        $request = Request::get('https://example.com/key.txt');

        $this->assertSame('GET', $request->method);
        $this->assertSame('https://example.com/key.txt', $request->url);
        $this->assertSame([], $request->headers);
        $this->assertNull($request->body);
    }

    public function testBuildsAJsonPostRequest(): void
    {
        $request = Request::postJson('https://api.indexnow.org/indexnow', [
            'host' => 'example.com',
            'urlList' => ['https://example.com/a?b=1&c=2', 'https://example.com/ö'],
        ]);

        $this->assertSame('POST', $request->method);
        $this->assertSame('application/json; charset=utf-8', $request->headers['Content-Type']);
        $this->assertSame(
            '{"host":"example.com","urlList":["https://example.com/a?b=1&c=2","https://example.com/ö"]}',
            $request->body,
        );
    }
}
