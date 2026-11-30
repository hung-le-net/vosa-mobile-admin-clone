<?php

namespace App\DataResources\Staff;

use App\DataResources\BaseDataResource;
use App\Models\Staff;
use App\DataResources\Department\DepartmentResource;
use App\Helpers\Utils\DateHelper;

class StaffResource extends BaseDataResource
{
    public $department;
    public $birthday;
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'fname',
        'lname',
        'gender',
        'department_id',
        'job_title',
        'phone',
        'address',
        'birthday',
        'department',
        'image'
    ];

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return Staff::class;
    }

    /**
     * Load data for output
     * @param Staff $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('department', $this->fields)) {
            $this->withField('department');
            $this->department = new DepartmentResource($obj->department);
        }
        $this->birthday = DateHelper::parse($obj->birthday);
    }
}
