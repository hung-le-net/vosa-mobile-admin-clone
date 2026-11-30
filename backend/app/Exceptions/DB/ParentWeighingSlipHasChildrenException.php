<?php

namespace App\Exceptions\DB;

use App\Exceptions\CodedException;
use App\Helpers\Enums\ErrorCodes;
use Throwable;

class ParentWeighingSlipHasChildrenException extends CodedException
{
    /**
     * @param mixed $code
     * @param string|null $message
     * @param Throwable|null $previous
     */
    public function __construct(int $code = ErrorCodes::ERR_CANNOT_SAVE_TO_DB, string $message = null, ?Throwable $previous = null)
    {
        parent::__construct($code, $message, $previous);
    }
}
