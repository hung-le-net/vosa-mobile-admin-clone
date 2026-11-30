<?php

namespace App\Repositories\WTransportTruck;

use App\Models\WTransportTruck;
use App\Repositories\BaseRepository;

class WTransportTruckRepository extends BaseRepository implements IWTransportTruckRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WTransportTruck::class;
    }
}
