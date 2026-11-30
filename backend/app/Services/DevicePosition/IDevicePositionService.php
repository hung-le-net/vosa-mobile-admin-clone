<?php

namespace App\Services\DevicePosition;

use App\Services\IService;

interface IDevicePositionService extends IService
{
    function searchForMap($rawConditions);
    function unlinkDevice($deviceId);
    function updateDevicePosition();

}
