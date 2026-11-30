<?php

namespace App\Repositories\VesselVoyage;

use App\Repositories\BaseRepository;
use App\Models\VesselVoyage;

class VesselVoyageRepository extends BaseRepository implements IVesselVoyageRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return VesselVoyage::class;
    }

    public function searchVesselName($query, $name)
    {
        return $query->whereHas('vessel', function ($query) use ($name) {
            $query->where('name', 'LIKE', "%$name%");
        });
    }

    public function searchTransportScheduleId($query, $id)
    {
        return $query->whereHas('transportSchedule', function ($query) use ($id) {
            $query->where('id', $id);
        });
    }
}
