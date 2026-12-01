<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests;

use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Exception\IndexNowException;
use Webrium\IndexNow\Exception\SubmissionException;
use Webrium\IndexNow\ResponseStatus;
use Webrium\IndexNow\SubmissionResult;

final class SubmissionResultTest extends TestCase
{
    public function testExposesItsValues(): void
    {
        $result = new SubmissionResult('https://api.indexnow.org/indexnow', 200, ['https://example.com/'], 'ok');

        $this->assertSame('https://api.indexnow.org/indexnow', $result->endpoint);
        $this->assertSame(200, $result->statusCode);
        $this->assertSame(['https://example.com/'], $result->urls);
        $this->assertSame('ok', $result->body);
        $this->assertSame(ResponseStatus::Ok, $result->status);
    }

    public function testSuccessfulResultsDoNotThrow(): void
    {
        $result = new SubmissionResult('https://api.indexnow.org/indexnow', 202, ['https://example.com/']);

        $this->assertTrue($result->isSuccessful());
        $this->assertFalse($result->isRetryable());
        $this->assertSame($result, $result->throwIfFailed());
    }

    public function testFailedResultsThrowWithTheResultAttached(): void
    {
        $result = new SubmissionResult('https://api.indexnow.org/indexnow', 429, ['https://example.com/']);

        $this->assertFalse($result->isSuccessful());
        $this->assertTrue($result->isRetryable());

        try {
            $result->throwIfFailed();
            $this->fail('A SubmissionException was expected.');
        } catch (SubmissionException $exception) {
            $this->assertInstanceOf(IndexNowException::class, $exception);
            $this->assertSame($result, $exception->result);
            $this->assertSame(429, $exception->getCode());
            $this->assertStringContainsString('HTTP 429', $exception->getMessage());
        }
    }
}
