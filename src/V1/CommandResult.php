<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1;

/**
 * Result of an API command execution.
 */
class CommandResult
{
    /**
     * Create a new CommandResult.
     *
     * @param bool $success Whether the request was successful (2xx status code).
     * @param string $statusCode HTTP status code as a string.
     * @param array<string, string> $headers Response headers.
     * @param mixed $body Decoded response body.
     */
    public function __construct(
        public readonly bool $success,
        public readonly string $statusCode,
        public readonly array $headers,
        public readonly mixed $body = null,
    ) {
    }
}
