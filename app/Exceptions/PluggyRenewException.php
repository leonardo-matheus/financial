<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class PluggyRenewException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $stage = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
