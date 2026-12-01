<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Http;

use Webrium\IndexNow\Exception\TransportException;

/**
 * Sends HTTP requests on behalf of the client.
 *
 * Implement this interface to plug in Guzzle, Symfony HttpClient, a framework
 * HTTP layer or a test double.
 */
interface Transport
{
    /**
     * Sends the request and returns the response, whatever its status code is.
     *
     * @throws TransportException When no response could be obtained.
     */
    public function send(Request $request): Response;
}
