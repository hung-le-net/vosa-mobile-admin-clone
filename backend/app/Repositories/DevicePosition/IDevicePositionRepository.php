<?php

namespace App\Repositories\DevicePosition;

use App\Repositories\IRepository;

interface IDevicePositionRepository extends IRepository
{
    function updatePosition($deviceId, $lat, $long, $position);
    function searchByBargeName($name, $query);
    function searchByBargeId($bargeId, $query);
    function searchSchedule($bargeId, $query);
}
