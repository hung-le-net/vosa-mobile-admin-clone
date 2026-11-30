<?php

namespace App\Repositories\Staff;

use App\Repositories\BaseRepository;
use App\Models\Staff;

class StaffRepository extends BaseRepository implements IStaffRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return Staff::class;
    }

    public function searchName($query, $name)
    {
        return $query->where("fname + ' ' + lname", 'LIKE', "%$name%");
    }
}