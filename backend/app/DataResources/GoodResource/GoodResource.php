<?php

namespace App\DataResources\GoodResource;

use App\DataResources\BaseDataResource;
use App\Models\Good;

class GoodResource extends BaseDataResource
{
    public $unit;
    public $category;
    public $units;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'unit_id',
        'unit',
        'category_id',
        'category',
        'units',
        'description',
        'image',
        'created_at',
        'created_by',
        'delete',
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Good::class;
    }

    /**
     * Load data for output
     * @param Good $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('unit', $this->fields)) {
            $this->withField('unit');
            $this->unit = $obj->unit;
        }

        if (in_array('category', $this->fields)) {
            $this->withField('category');
            $this->category = $obj->category;
        }

        if (in_array('units', $this->fields)) {
            $this->withField('units');
            $this->units = $obj->units;
        }

        if ($obj->voyageBargeDetail()) {
            $this->delete = true;
        }
    }
}
