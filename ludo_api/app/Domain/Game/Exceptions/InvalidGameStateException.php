<?php

namespace App\Domain\Game\Exceptions;

use Exception;

class InvalidGameStateException extends Exception
{
    public function __construct(string $message = 'Invalid game state.', int $code = 0)
    {
        parent::__construct($message, $code);
    }
}
