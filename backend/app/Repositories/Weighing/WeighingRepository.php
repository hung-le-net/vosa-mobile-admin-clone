<?php

namespace App\Repositories\Weighing;

use App\Models\Weighing;
use App\Repositories\BaseRepository;

class WeighingRepository extends BaseRepository implements IWeighingRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Weighing::class;
    }
}
