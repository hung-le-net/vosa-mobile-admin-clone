<?php

namespace App\Repositories\GoodUnit;

use App\Repositories\BaseRepository;
use App\Models\GoodUnit;

class GoodUnitRepository extends BaseRepository implements IGoodUnitRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return GoodUnit::class;
    }
}
