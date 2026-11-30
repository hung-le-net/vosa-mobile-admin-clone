<?php

namespace App\Repositories\GoodUndergroundWarehouse;

use App\Models\GoodUndergroundWarehouse;
use App\Repositories\BaseRepository;

class GoodUndergroundWarehouseRepository extends BaseRepository implements IGoodUndergroundWarehouseRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return GoodUndergroundWarehouse::class;
    }
}
