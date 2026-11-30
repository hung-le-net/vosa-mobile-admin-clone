<?php

namespace App\Services\MinningReport;

use App\Services\IService;

interface IMinningReportService extends IService
{
    public function getDailyReport($request);
    public function getBargeStatusReport($transportScheduleId, $request);
    public function getDeliveryDetailReport($request);
    public function getScheduleMakePlanReport($request);

    public function getScheduleOptions($request);

    public function getVoyageOptionsByTransportScheduleId($transportScheduleId, $request);

    public function getGoodOwnerOptionsByScheduleId($transportScheduleId, $request);

    public function getReportDataProductionSummaryByGoodOwner($scheduleId, $request);

    public function getReportDataProductionSummaryByBarge($scheduleId, $request);

    public function getReportDataProductionSummaryByShift($scheduleId, $request);

    public function getReportDataProductionSummaryByGoodOwnerChart($scheduleId, $request);

    public function getReportDataProductionSummaryByLocationToChart($scheduleId, $request);

    public function getLastTimeRangeOfWS($transportScheduleId);
}
