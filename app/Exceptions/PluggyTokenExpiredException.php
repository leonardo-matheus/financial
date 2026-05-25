<?php

namespace App\Exceptions;

use RuntimeException;

class PluggyTokenExpiredException extends RuntimeException
{
    public function __construct(string $message = 'O token da Pluggy expirou. Acesse meu.pluggy.ai para que a extensão capture um novo.')
    {
        parent::__construct($message);
    }
}
