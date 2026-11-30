<?php

namespace App\Repositories\TransportTruck;

use App\Repositories\IRepository;

interface ITransportTruckRepository extends IRepository
{
    function enableTransportTruckOperatorStatus($transportTruckId, $operatorStatus);
    function reCheckPickUp($scheduleId, $carPlate, $moocNo);
}
