<?php

namespace App\DataResources\GoodUnit;

use App\DataResources\BaseDataResource;
use App\Models\GoodUnit;

class GoodUnitResource extends BaseDataResource
{
    public $good;
    public $unit;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'good',
        'good_id',
        'unit',
        'unit_id',
        'created_at',
        'created_by',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return GoodUnit::class;
    }

    /**
     * Load data for output
     * @param GoodUnit $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->good = $obj->good;
        $this->unit = $obj->unit;
    }
}
