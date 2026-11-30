<?php

namespace App\Repositories\Device;

use App\Helpers\Common\MetaInfo;
use App\Models\Role;
use App\Repositories\IRepository;

interface IDeviceRepository extends IRepository
{
    function updateDeviceStatus();
}
