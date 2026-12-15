<?php

declare(strict_types=1);

namespace UseZend;

/**
 * Thrown by every SDK method on failure: API errors, timeouts and transport
 * failures alike.
 */
class ZendException extends \RuntimeException
{
    /**
     * @param string      $name       Failure category: "api_error", "timeout", "application_error",
     *                                or a server-provided value such as "validation_error".
     * @param int|null    $statusCode HTTP status code, or null when the error is not from an HTTP response.
     * @param string|null $errorCode  Provider error code, when available.
     */
    public function __construct(
        string $message,
        private readonly string $name = 'application_error',
        private readonly ?int $statusCode = null,
        private readonly ?string $errorCode = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }

    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }
}
