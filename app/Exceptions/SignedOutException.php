<?php

namespace App\Exceptions;

use RuntimeException;

/** The API sign-in expired or was revoked: send the user back to the login page. */
class SignedOutException extends RuntimeException
{
}
