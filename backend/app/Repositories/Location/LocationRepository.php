<?php

namespace App\Repositories\Location;

use App\Models\Location;
use App\Repositories\BaseRepository;

class LocationRepository extends BaseRepository implements ILocationRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Location::class;
    }
}
