<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests\Http;

use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Exception\IndexNowException;
use Webrium\IndexNow\Exception\TransportException;
use Webrium\IndexNow\Http\CurlTransport;
use Webrium\IndexNow\Http\Request;

final class CurlTransportTest extends TestCase
{
    protected function setUp(): void
    {
        if (!extension_loaded('curl')) {
            $this->markTestSkipped('The curl extension is not available.');
        }
    }

    public function testFailsWithATransportExceptionWhenNothingListens(): void
    {
        // Port 1 on the loopback interface is closed: nothing leaves this machine.
        $transport = new CurlTransport(timeout: 2, connectTimeout: 1);

        try {
            $transport->send(Request::get('http://127.0.0.1:1/'));
            $this->fail('A TransportException was expected.');
        } catch (TransportException $exception) {
            $this->assertInstanceOf(IndexNowException::class, $exception);
            $this->assertStringContainsString('http://127.0.0.1:1/', $exception->getMessage());
        }
    }
}
