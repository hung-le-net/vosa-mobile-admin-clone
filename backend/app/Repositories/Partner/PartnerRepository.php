<?php

namespace App\Repositories\Partner;

use App\Repositories\BaseRepository;
use App\Models\Partner;

class PartnerRepository extends BaseRepository implements IPartnerRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Partner::class;
    }
}
