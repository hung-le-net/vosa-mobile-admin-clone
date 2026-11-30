<?php

namespace App\Repositories\TransportScheduleDetail;

use App\Repositories\IRepository;

interface ITransportScheduleDetailRepository extends IRepository
{
    function searchDetailIds($query, $ids);
    function generateScheduleNumber($scheduleId);
    function queryType($query, $type);
    function deleteDetails($scheduleId);
    function importTransportScheduleDetail($data);
    function getDetails($scheduleId);
}
