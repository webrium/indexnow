<?php

declare(strict_types=1);

namespace Webrium\IndexNow;

/**
 * Meaning of the HTTP status codes returned by an IndexNow endpoint.
 */
enum ResponseStatus
{
    case Ok;
    case Accepted;
    case BadRequest;
    case Forbidden;
    case UnprocessableEntity;
    case TooManyRequests;
    case ServerError;
    case Unknown;

    public static function fromCode(int $code): self
    {
        return match (true) {
            $code === 200 => self::Ok,
            $code === 202 => self::Accepted,
            $code === 400 => self::BadRequest,
            $code === 403 => self::Forbidden,
            $code === 422 => self::UnprocessableEntity,
            $code === 429 => self::TooManyRequests,
            $code >= 500 && $code <= 599 => self::ServerError,
            default => self::Unknown,
        };
    }

    /**
     * Whether the search engine received the URLs.
     *
     * "Accepted" means the URLs were received but the key is still being validated.
     */
    public function isSuccessful(): bool
    {
        return $this === self::Ok || $this === self::Accepted;
    }

    /**
     * Whether trying again later may succeed.
     */
    public function isRetryable(): bool
    {
        return $this === self::TooManyRequests || $this === self::ServerError;
    }

    public function description(): string
    {
        return match ($this) {
            self::Ok => 'The URLs were submitted successfully.',
            self::Accepted => 'The URLs were received; the key is still being validated.',
            self::BadRequest => 'The request was invalid.',
            self::Forbidden => 'The key was not found, or it does not match the key file.',
            self::UnprocessableEntity => 'The URLs do not belong to the host, or the key does not match the schema.',
            self::TooManyRequests => 'Too many requests were sent (possible spam); try again later.',
            self::ServerError => 'The search engine reported a server error; try again later.',
            self::Unknown => 'The search engine returned an unexpected status code.',
        };
    }
}
