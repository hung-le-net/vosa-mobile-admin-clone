<?php

namespace App\Repositories\GoodQuality;

use App\Repositories\BaseRepository;
use App\Models\GoodQuality;

class GoodQualityRepository extends BaseRepository implements IGoodQualityRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return GoodQuality::class;
    }
}
