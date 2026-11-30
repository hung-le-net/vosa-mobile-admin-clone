<?php

namespace App\DataResources\GoodCategory;

use App\DataResources\BaseDataResource;
use App\Models\GoodCategory;

class GoodCategoryResource extends BaseDataResource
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
        'children',
        'created_at',
        'created_by',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return GoodCategory::class;
    }

    /**
     * Load data for output
     * @param GoodCategory $obj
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

        if ($obj->children->count() || $obj->goods->count() || $obj->children->count()) {
            $this->delete = true;
        }
    }
}
