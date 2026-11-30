<?php

namespace App\Repositories\WWeighing;

use App\Models\WWeighing;
use App\Repositories\BaseRepository;

class WWeighingRepository extends BaseRepository implements IWWeighingRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WWeighing::class;
    }
}
