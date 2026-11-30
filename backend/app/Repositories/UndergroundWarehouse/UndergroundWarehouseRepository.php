<?php

namespace App\Repositories\UndergroundWarehouse;

use App\Repositories\BaseRepository;
use App\Models\UndergroundWarehouse;

class UndergroundWarehouseRepository extends BaseRepository implements IUndergroundWarehouseRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return UndergroundWarehouse::class;
    }
}
