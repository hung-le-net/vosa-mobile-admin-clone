<?php

namespace App\DataResources\InventoryCheck;

use App\DataResources\BaseDataResource;
use App\Models\InventoryCheck;

class InventoryCheckResource extends BaseDataResource
{
    public $warehouse_good;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'description',
        'check_date',
        'warehouse_good_id',
        'warehouse_good',
        'total_weight',
        'total_weight_actual',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return InventoryCheck::class;
    }

    /**
     * Load data for output
     * @param InventoryCheck $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->warehouse_good = $obj->warehouseGood;
    }
}
