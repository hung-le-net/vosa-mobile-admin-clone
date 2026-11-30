<?php

namespace App\DataResources\Department;

use App\DataResources\BaseDataResource;
use App\Models\Department;
use App\Models\Staff;
use App\DataResources\Staff\StaffResource;

class DepartmentResource extends BaseDataResource
{
    public $manager;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'name',
        'manager_id',
        'manager'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Department::class;
    }

    /**
     * Load data for output
     * @param Department $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('manager', $this->fields)) {
            $this->withField('manager');
            $this->manager = new StaffResource($obj->manager);
        }
    }
}
