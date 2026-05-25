<?php

namespace App\Exceptions;

use RuntimeException;

class PluggyTokenMissingException extends RuntimeException
{
    public function __construct(string $message = 'Nenhum token Pluggy capturado. Configure a integração em /settings/pluggy-bridge.')
    {
        parent::__construct($message);
    }
}
