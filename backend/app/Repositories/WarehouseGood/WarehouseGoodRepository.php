<?php

namespace App\Repositories\WarehouseGood;

use App\Repositories\BaseRepository;
use App\Models\WarehouseGood;

class WarehouseGoodRepository extends BaseRepository implements IWarehouseGoodRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WarehouseGood::class;
    }

    public function createWarehouseGood($data)
    {
        return WarehouseGood::create(
            [
                'warehouse_id' => $data['warehouse_id'],
                'vessel_voyage_id' => $data['vessel_voyage_id'],
                'good_id' => $data['good_id'],
                'good_unit_id' => $data['good_unit_id'],
                'partner_id' => $data['partner_id'],
                'customer_id' => $data['partner_id'],
                'total_weight' => $data['total_weight'],
                'packaging_unit_id' => $data['packaging_unit_id']
            ]
        );
    }

    public function searchVesselId($query, $vesselId)
    {
        return $query->whereHas('wVesselVoyage', function ($query) use ($vesselId) {
            $query->where('vessel_id', $vesselId);
        });
    }
}
