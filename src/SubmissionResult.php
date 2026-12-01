<?php

declare(strict_types=1);

namespace Webrium\IndexNow;

use Webrium\IndexNow\Exception\SubmissionException;

/**
 * Outcome of one request sent to an IndexNow endpoint.
 */
final class SubmissionResult
{
    public readonly ResponseStatus $status;

    /**
     * @param list<string> $urls URLs contained in the request.
     */
    public function __construct(
        public readonly string $endpoint,
        public readonly int $statusCode,
        public readonly array $urls,
        public readonly string $body = '',
    ) {
        $this->status = ResponseStatus::fromCode($statusCode);
    }

    public function isSuccessful(): bool
    {
        return $this->status->isSuccessful();
    }

    public function isRetryable(): bool
    {
        return $this->status->isRetryable();
    }

    public function message(): string
    {
        return $this->status->description();
    }

    /**
     * @throws SubmissionException When the endpoint did not accept the URLs.
     */
    public function throwIfFailed(): self
    {
        if (!$this->isSuccessful()) {
            throw SubmissionException::fromResult($this);
        }

        return $this;
    }
}
