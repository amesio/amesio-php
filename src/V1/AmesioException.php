<?php

// Copyright (c) Amesio <support@amesio.com>

declare(strict_types=1);

namespace Amesio\Sdk\V1;

/**
 * Base exception for all Amesio API errors.
 */
class AmesioException extends \RuntimeException
{
    /** HTTP status code. */
    private int $statusCode;

    /** Raw response body. */
    private mixed $body;

    /**
     * Create a new AmesioException.
     *
     * @param string $message Human-readable error message.
     * @param int $statusCode HTTP status code.
     * @param mixed $body Raw response body.
     */
    public function __construct(string $message = '', int $statusCode = 0, mixed $body = null)
    {
        parent::__construct($message);
        $this->statusCode = $statusCode;
        $this->body = $body;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getBody(): mixed
    {
        return $this->body;
    }
}
