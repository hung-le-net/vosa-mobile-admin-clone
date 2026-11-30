<?php

namespace App\Repositories\InventoryCheck;

use App\Repositories\BaseRepository;
use App\Models\InventoryCheck;

class InventoryCheckRepository extends BaseRepository implements IInventoryCheckRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return InventoryCheck::class;
    }
}
