<?php

namespace App\DataResources\GoodUndergroundWarehouse;

use App\DataResources\BaseDataResource;
use App\Models\GoodUndergroundWarehouse;

class GoodUndergroundWarehouseResource extends BaseDataResource
{

    public $underground_warehouse;
    public $good;

    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'underground_warehouse_id',
        'good_id',
        'quantity',
        'good',
        'underground_warehouse',
        'created_at',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return GoodUndergroundWarehouse::class;
    }

    /**
     * Load data for output
     * @param GoodUndergroundWarehouse $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->underground_warehouse = $obj->undergroundWarehouse;
        $this->good = $obj->good;

        if ($this->good && !isset($this->good->unit) && $obj->good->unit_id) {
            $this->good->load('unit');
        }
    }
}
