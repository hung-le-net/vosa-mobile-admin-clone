<?php

namespace App\Repositories\WarehouseGood;

use App\Repositories\IRepository;

interface IWarehouseGoodRepository extends IRepository
{
    public function createWarehouseGood($data);
    public function searchVesselId($query, $vesselId);
}
