<?php

namespace App\Services\Location;

use App\Services\IService;

interface ILocationService extends IService
{
    function linkDevice($id, $deviceId);
    function unlinkDevice($id);
}
