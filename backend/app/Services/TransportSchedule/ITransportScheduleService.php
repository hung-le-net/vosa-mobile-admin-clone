<?php

namespace App\Services\TransportSchedule;

use App\Services\IService;

interface ITransportScheduleService extends IService
{
    function completeTransportSchedule($data);
    function endTransportSchedule($id);
    function getPositionNeoPort($id);
}
