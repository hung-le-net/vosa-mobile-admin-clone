<?php

namespace App\Repositories\BargeStatus;

use App\Models\BargeStatus;
use App\Repositories\BaseRepository;

class BargeStatusRepository extends BaseRepository implements IBargeStatusRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return BargeStatus::class;
    }
}
