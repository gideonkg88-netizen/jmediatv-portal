<?php

namespace App\Exceptions;

use RuntimeException;

/** The API answered with an error. $message is safe to show to the user. */
class ApiException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message, public readonly ?string $errorCode = null)
    {
        parent::__construct($message, $status);
    }
}
