<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Exception;

use RuntimeException;
use Webrium\IndexNow\SubmissionResult;

/**
 * Thrown by {@see SubmissionResult::throwIfFailed()} when a submission was rejected.
 */
final class SubmissionException extends RuntimeException implements IndexNowException
{
    public function __construct(string $message, public readonly SubmissionResult $result)
    {
        parent::__construct($message, $result->statusCode);
    }

    public static function fromResult(SubmissionResult $result): self
    {
        return new self(
            sprintf('IndexNow submission failed with HTTP %d: %s', $result->statusCode, $result->message()),
            $result,
        );
    }
}
