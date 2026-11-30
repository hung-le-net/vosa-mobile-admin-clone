<?php

namespace App\Services\Dashboard;

use App\Services\IService;

interface IDashboardService extends IService
{
    public function getGoodDataFromPortOfScheduleId($scheduleId);

    public function getDataByShiftFromEarliestDate($scheduleId, $request);
}
