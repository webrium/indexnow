<?php

declare(strict_types=1);

namespace Webrium\IndexNow\Exception;

use Throwable;

/**
 * Marker interface implemented by every exception thrown by this library.
 *
 * Catch it to handle all library errors in one place.
 */
interface IndexNowException extends Throwable
{
}
