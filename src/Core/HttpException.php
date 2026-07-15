<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * An exception that maps directly to an HTTP status code (404, 419, 403, ...).
 * The kernel renders these as branded error pages instead of a 500.
 */
class HttpException extends RuntimeException
{
    public function __construct(
        private readonly int $statusCode = 500,
        string $message = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public static function notFound(string $message = 'Page introuvable.'): self
    {
        return new self(404, $message);
    }

    public static function forbidden(string $message = 'Accès refusé.'): self
    {
        return new self(403, $message);
    }

    public static function pageExpired(string $message = 'Session expirée, veuillez réessayer.'): self
    {
        return new self(419, $message);
    }
}
