<?php

namespace App\Services\TransportTruck;

use App\Services\IService;

interface ITransportTruckService extends IService
{
    function getGoodOwnerOptionsByTransportScheduleId($transportScheduleId);
    function getCustomerOptionsByGoodOwnerId($goodOwnerId);
    function getGoodOwnersByTransportScheduleId($transportScheduleId);
    function enableTransportTruckOperatorStatus($transportTruckId);
}
