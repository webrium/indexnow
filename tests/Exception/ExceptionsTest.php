<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests\Exception;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Webrium\IndexNow\Exception\IndexNowException;
use Webrium\IndexNow\Exception\InvalidKeyException;
use Webrium\IndexNow\Exception\InvalidUrlException;
use Webrium\IndexNow\Exception\SubmissionException;
use Webrium\IndexNow\Exception\TransportException;
use Webrium\IndexNow\SubmissionResult;

final class ExceptionsTest extends TestCase
{
    public function testEveryExceptionImplementsTheMarkerInterface(): void
    {
        $exceptions = [
            InvalidKeyException::invalidCharacters(),
            InvalidUrlException::emptyList(),
            TransportException::missingExtension('curl'),
            SubmissionException::fromResult(new SubmissionResult('https://api.indexnow.org/indexnow', 403, [])),
        ];

        foreach ($exceptions as $exception) {
            $this->assertInstanceOf(IndexNowException::class, $exception, $exception::class);
        }
    }

    public function testExceptionsExtendTheMatchingSplClasses(): void
    {
        $this->assertInstanceOf(InvalidArgumentException::class, InvalidKeyException::invalidCharacters());
        $this->assertInstanceOf(InvalidArgumentException::class, InvalidUrlException::emptyList());
        $this->assertInstanceOf(RuntimeException::class, TransportException::missingExtension('curl'));
    }

    public function testMessagesAreDescriptive(): void
    {
        $this->assertStringContainsString('between 8 and 128', InvalidKeyException::invalidLength(3, 8, 128)->getMessage());
        $this->assertStringContainsString('/missing', InvalidKeyException::invalidDirectory('/missing')->getMessage());
        $this->assertStringContainsString('not-a-url', InvalidUrlException::malformed('not-a-url')->getMessage());
        $this->assertStringContainsString('"curl"', TransportException::missingExtension('curl')->getMessage());
    }

    public function testTransportExceptionKeepsThePreviousException(): void
    {
        $previous = new RuntimeException('boom');
        $exception = TransportException::requestFailed('https://example.com', 'boom', $previous);

        $this->assertSame($previous, $exception->getPrevious());
    }
}
