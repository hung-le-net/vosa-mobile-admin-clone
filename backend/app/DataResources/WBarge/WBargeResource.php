<?php

namespace App\DataResources\WBarge;

use App\DataResources\BaseDataResource;
use App\Models\WBarge;
use App\DataResources\BargeStatus\BargeStatusResource;

class WBargeResource extends BaseDataResource
{
    public $status;
    public $allowDelete;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'allowDelete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return WBarge::class;
    }

    /**
     * Load data for output
     * @param WBarge $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        $this->allowDelete = $obj->wWeighingSlips()->count() != 0;
        
    }
}
