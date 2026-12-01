<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\ResponseStatus;

final class ResponseStatusTest extends TestCase
{
    #[DataProvider('codes')]
    public function testMapsStatusCodes(int $code, ResponseStatus $status, bool $successful, bool $retryable): void
    {
        $actual = ResponseStatus::fromCode($code);

        $this->assertSame($status, $actual);
        $this->assertSame($successful, $actual->isSuccessful());
        $this->assertSame($retryable, $actual->isRetryable());
    }

    /**
     * @return array<string, array{int, ResponseStatus, bool, bool}>
     */
    public static function codes(): array
    {
        return [
            '200' => [200, ResponseStatus::Ok, true, false],
            '202' => [202, ResponseStatus::Accepted, true, false],
            '400' => [400, ResponseStatus::BadRequest, false, false],
            '403' => [403, ResponseStatus::Forbidden, false, false],
            '422' => [422, ResponseStatus::UnprocessableEntity, false, false],
            '429' => [429, ResponseStatus::TooManyRequests, false, true],
            '500' => [500, ResponseStatus::ServerError, false, true],
            '503' => [503, ResponseStatus::ServerError, false, true],
            '301' => [301, ResponseStatus::Unknown, false, false],
            '404' => [404, ResponseStatus::Unknown, false, false],
        ];
    }

    public function testEveryStatusHasADescription(): void
    {
        foreach (ResponseStatus::cases() as $status) {
            $this->assertNotSame('', $status->description(), $status->name);
        }
    }
}
