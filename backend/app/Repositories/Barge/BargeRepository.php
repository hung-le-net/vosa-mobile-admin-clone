<?php

namespace App\Repositories\Barge;

use App\Models\Barge;
use App\Repositories\BaseRepository;

class BargeRepository extends BaseRepository implements IBargeRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Barge::class;
    }
}
