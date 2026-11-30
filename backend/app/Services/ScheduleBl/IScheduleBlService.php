<?php

namespace App\Services\ScheduleBl;

use App\Services\IService;

interface IScheduleBlService extends IService
{
    public function updateListDistributeGoodByScheduleBlId($scheduleBlId, $request);

    public function getDestinationPortOptionsByScheduleBlId($scheduleBlId);
}
