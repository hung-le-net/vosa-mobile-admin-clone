<?php

namespace App\Exceptions\Business;

use App\Exceptions\CodedException;
use App\Helpers\Enums\ErrorCodes;
use Throwable;

class WarehouseReportFilterException extends CodedException
{
    public function __construct(int $code = ErrorCodes::ERR_WAREHOUSE_REPORT_FILTER, string $message = null, ?Throwable $previous = null)
    {
        parent::__construct($code, $message, $previous);
    }
}
