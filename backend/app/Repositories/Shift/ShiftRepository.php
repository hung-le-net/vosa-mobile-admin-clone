<?php

namespace App\Repositories\Shift;

use App\Repositories\BaseRepository;
use App\Models\Shift;

class ShiftRepository extends BaseRepository implements IShiftRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Shift::class;
    }
}
