<?php

namespace App\DataResources\User;

use App\DataResources\BaseDataResource;
use App\DataResources\Company\CompanyResource;
use App\DataResources\Role\RoleResource;
use App\Models\User;

class UserResource extends BaseDataResource
{
    /**
     * @var array|string[]
     */
    protected array $fields = [
        'id',
        'username',
        'email',
        'enable',
        'fname',
        'lname',
        'gender',
        'address',
        'phone',
        'birthday',
        'avatar',
        'role_id',
        'staff_id',
        'roles',
        'staff',
        'transport_schedule_id',
        'transport_schedule_name',
        'email_to_send',
        'plain_password',
    ];

    protected $role;

    /**
     * Return the model class of this resource
     */
    public function modelClass(): string
    {
        return User::class;
    }

    /**
     * Load data for output
     * @param User $obj
     * @return void
     */
    public function load(mixed $obj): void
    {
        parent::copy($obj, $this->fields);

        if (in_array('roles', $this->fields)) {
            $this->withField('role');
            $this->role = $obj->roles;
        }

        if ($obj->transport_schedule) {
            $this->transport_schedule_name = $obj->transport_schedule->name;
        }
    }
}
