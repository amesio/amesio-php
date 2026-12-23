<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1;

/**
 * Raised when the rate limit is exceeded (429).
 */
class RateLimitException extends AmesioException
{
}
