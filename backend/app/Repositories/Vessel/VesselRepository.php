<?php

namespace App\Repositories\Vessel;

use App\Repositories\BaseRepository;
use App\Models\Vessel;

class VesselRepository extends BaseRepository implements IVesselRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Vessel::class;
    }

    public function searchOwnerName($query, $name)
    {
        return $query->whereHas('owner', function ($query) use ($name) {
            $query->where('company_name', 'LIKE', "%$name%");
        });
    }
}
