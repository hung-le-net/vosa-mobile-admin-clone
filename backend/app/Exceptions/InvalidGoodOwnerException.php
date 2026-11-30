<?php

namespace App\Exceptions;

use Exception;

class InvalidGoodOwnerException extends Exception
{
    // You can customize the exception if needed
    public function __construct($message = "BoL is not belong to the good owner", $code = 0, Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
