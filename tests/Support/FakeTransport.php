<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Tests\Support;

use LogicException;
use Webrium\IndexNow\Exception\TransportException;
use Webrium\IndexNow\Http\Request;
use Webrium\IndexNow\Http\Response;
use Webrium\IndexNow\Http\Transport;

/**
 * Test double that records requests and replays queued responses.
 *
 * It never touches the network, so tests cannot reach a real search engine.
 */
final class FakeTransport implements Transport
{
    /** @var list<Request> */
    public array $requests = [];

    /** @var list<Response|TransportException> */
    private array $queue = [];

    public function __construct(private readonly int $defaultStatus = 200)
    {
    }

    public function queue(Response|TransportException ...$responses): self
    {
        foreach ($responses as $response) {
            $this->queue[] = $response;
        }

        return $this;
    }

    public function send(Request $request): Response
    {
        $this->requests[] = $request;

        $next = array_shift($this->queue) ?? new Response($this->defaultStatus);

        if ($next instanceof TransportException) {
            throw $next;
        }

        return $next;
    }

    public function lastRequest(): Request
    {
        return $this->requests[array_key_last($this->requests)]
            ?? throw new LogicException('No request has been sent yet.');
    }

    /**
     * Decoded JSON body of the given request (the last one by default).
     *
     * @return array<string, mixed>
     */
    public function payload(?int $index = null): array
    {
        $request = $index === null ? $this->lastRequest() : $this->requests[$index];

        return json_decode((string) $request->body, true, flags: JSON_THROW_ON_ERROR);
    }
}
