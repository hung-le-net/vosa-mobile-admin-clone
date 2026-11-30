<?php

namespace App\Repositories\GoodCategory;

use App\Repositories\BaseRepository;
use App\Models\GoodCategory;


class GoodCategoryRepository extends BaseRepository implements IGoodCategoryRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return GoodCategory::class;
    }
}
