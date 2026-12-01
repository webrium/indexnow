<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Webrium\IndexNow\Http\Response;

final class ResponseTest extends TestCase
{
    public function testExposesItsValues(): void
    {
        $response = new Response(202, 'accepted', ['content-type' => 'text/plain']);

        $this->assertSame(202, $response->statusCode);
        $this->assertSame('accepted', $response->body);
        $this->assertSame(['content-type' => 'text/plain'], $response->headers);
    }

    #[DataProvider('statusCodes')]
    public function testDetectsSuccessfulStatusCodes(int $code, bool $expected): void
    {
        $this->assertSame($expected, (new Response($code))->isSuccessful());
    }

    /**
     * @return array<string, array{int, bool}>
     */
    public static function statusCodes(): array
    {
        return [
            '200' => [200, true],
            '202' => [202, true],
            '299' => [299, true],
            '301' => [301, false],
            '403' => [403, false],
            '429' => [429, false],
            '500' => [500, false],
        ];
    }
}
