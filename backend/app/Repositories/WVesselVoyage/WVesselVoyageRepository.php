<?php

namespace App\Repositories\WVesselVoyage;

use App\Repositories\BaseRepository;
use App\Models\WVesselVoyage;

class WVesselVoyageRepository extends BaseRepository implements IWVesselVoyageRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WVesselVoyage::class;
    }
}
