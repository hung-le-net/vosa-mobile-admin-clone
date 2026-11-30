<?php

namespace App\DataResources\Weighing;

use App\DataResources\BaseDataResource;
use App\Helpers\Utils\DateHelper;
use App\Models\Weighing;

class WeighingResource extends BaseDataResource
{
    public $created_at;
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
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Weighing::class;
    }

    /**
     * Load data for output
     * @param Weighing $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        $this->created_at = DateHelper::parseWithTime($obj->created_at);
        if ($obj->weighingSlips->count() || $obj->transportTrucks->count()) {
            $this->delete = true;
        }
    }
}
