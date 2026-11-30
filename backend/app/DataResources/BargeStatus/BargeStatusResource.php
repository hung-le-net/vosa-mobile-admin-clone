<?php

namespace App\DataResources\BargeStatus;

use App\DataResources\BaseDataResource;
use App\Models\BargeStatus;

class BargeStatusResource extends BaseDataResource
{
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'color',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return BargeStatus::class;
    }

    /**
     * Load data for output
     * @param BargeStatus $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);
        if ($obj->voyageBarge->count()) {
            $this->delete = true;
        }
    }
}
