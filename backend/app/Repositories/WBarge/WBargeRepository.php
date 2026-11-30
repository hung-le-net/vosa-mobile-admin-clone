<?php

namespace App\Repositories\WBarge;

use App\Models\Barge;
use App\Models\WBarge;
use App\Repositories\BaseRepository;

class WBargeRepository extends BaseRepository implements IWBargeRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WBarge::class;
    }
}
