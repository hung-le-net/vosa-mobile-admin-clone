<?php

namespace App\Repositories\DeviceOperation;

use App\Repositories\BaseRepository;
use App\Models\DeviceOperation;

class DeviceOperationRepository extends BaseRepository implements IDeviceOperationRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return DeviceOperation::class;
    }
}
