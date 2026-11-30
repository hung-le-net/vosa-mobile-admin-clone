<?php

namespace App\DataResources\WWeighing;

use App\DataResources\BaseDataResource;
use App\Helpers\Utils\DateHelper;
use App\Models\WWeighing;

class WWeighingResource extends BaseDataResource
{
    public $created_at;
    public $warehouse;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'tonnage',
        'address',
        'created_by',
        'created_at',
        'delete',
        'warehouse',
        'warehouse_id'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WWeighing::class;
    }

    /**
     * Load data for output
     * @param WWeighing $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->created_at = DateHelper::parseWithTime($obj->created_at);
        $this->warehouse = $obj->warehouse;
    }
}
