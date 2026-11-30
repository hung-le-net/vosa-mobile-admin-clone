<?php

namespace App\Repositories\Unit;

use App\Repositories\BaseRepository;
use App\Models\Unit;

class UnitRepository extends BaseRepository implements IUnitRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Unit::class;
    }
}
