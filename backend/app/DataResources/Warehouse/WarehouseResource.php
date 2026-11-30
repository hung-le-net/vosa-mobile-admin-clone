<?php

namespace App\DataResources\Warehouse;

use App\DataResources\BaseDataResource;
use App\DataResources\Partner\PartnerResource;
use App\Helpers\Utils\DateHelper;
use App\Models\Warehouse;

class WarehouseResource extends BaseDataResource
{
    public $partner;
    public $created_at;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'address',
        'description',
        'partner',
        'created_at',
        'created_by',
        'delete',
        'owner_name'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Warehouse::class;
    }

    /**
     * Load data for output
     * @param Warehouse $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        $this->created_at = DateHelper::parseWithTime($obj->created_at);
    }
}
