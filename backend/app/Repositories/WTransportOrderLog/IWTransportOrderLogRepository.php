<?php

namespace App\Repositories\WTransportOrderLog;

use App\Repositories\IRepository;

interface IWTransportOrderLogRepository extends IRepository
{
    function createLog($activity, $wTransportOrderId = null, $state = null, $logDate = null);
}
