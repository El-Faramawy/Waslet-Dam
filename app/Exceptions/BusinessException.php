<?php

declare(strict_types=1);

namespace App\Exceptions;

use Exception;
use Throwable;

class BusinessException extends Exception
{
    public function __construct(
        protected string $errorKey,
        protected int $statusCode = 400,
        ?Throwable $previous = null
    ) {
        parent::__construct($errorKey, $statusCode, $previous);
    }

    public function getErrorKey(): string
    {
        return $this->errorKey;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
}
