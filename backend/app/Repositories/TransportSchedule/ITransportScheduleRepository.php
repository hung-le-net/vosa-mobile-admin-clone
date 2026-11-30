<?php

namespace App\Repositories\TransportSchedule;

use App\Repositories\IRepository;

interface ITransportScheduleRepository extends IRepository
{
    function searchVesselName($query, $name);
    function searchVesselId($query, $id);
    function updateTotalProductionActual($id, $total, $add = true);
    function searchStatusSchedule($query, $status);
    function createSchedule($data);
    function updateActive($id);

    function updateListDistributeGoodByScheduleBlId($scheduleBlId, $listDistributeGood);
    function getDestinationPortOptionsByScheduleBlId($scheduleBlId);

}
