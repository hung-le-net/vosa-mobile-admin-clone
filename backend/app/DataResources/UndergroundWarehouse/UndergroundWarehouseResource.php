<?php

namespace App\DataResources\UndergroundWarehouse;

use App\DataResources\BaseDataResource;
use App\Models\UndergroundWarehouse;

class UndergroundWarehouseResource extends BaseDataResource
{
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'created_at',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return UndergroundWarehouse::class;
    }

    /**
     * Load data for output
     * @param UndergroundWarehouse $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        
    }
}
