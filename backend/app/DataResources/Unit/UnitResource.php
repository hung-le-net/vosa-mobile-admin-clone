<?php

namespace App\DataResources\Unit;

use App\DataResources\BaseDataResource;
use App\Models\Unit;

class UnitResource extends BaseDataResource
{
    public $parent;
    public $children;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'parent_id',
        'unit_conversion_ratio',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Unit::class;
    }

    /**
     * Load data for output
     * @param Unit $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('parent', $this->fields)) {
            $this->withField('parent');
            $this->parent = $obj->parent;
        }
        if (in_array('children', $this->fields)) {
            $this->withField('children');
            $this->children = $obj->children;
        }
    }
}
