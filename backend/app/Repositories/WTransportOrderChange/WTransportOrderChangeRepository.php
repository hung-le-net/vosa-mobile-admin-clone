<?php

namespace App\Repositories\WTransportOrderChange;

use App\Models\WTransportOrderChange;
use App\Repositories\BaseRepository;

class WTransportOrderChangeRepository extends BaseRepository implements IWTransportOrderChangeRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WTransportOrderChange::class;
    }
}
