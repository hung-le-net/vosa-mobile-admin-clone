<?php

namespace App\Repositories\VoyageBargeLog;

use App\Repositories\IRepository;

interface IVoyageBargeLogRepository extends IRepository
{
    function createLog($activity, $voyageBargeId = null, $vesselVoyageId = null, $deviceId = null, $bargeStatusId = null, $locationId, $logDate = null);
}
