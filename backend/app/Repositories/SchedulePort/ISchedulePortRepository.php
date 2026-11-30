<?php

namespace App\Repositories\SchedulePort;

use App\Repositories\IRepository;

interface ISchedulePortRepository extends IRepository
{
    function createSchedulePort($data);
    function updateNewLocation($voyageBargeId, $locationId);
    function deletePort($id);
    function searchBlList($query, $bls);

}
