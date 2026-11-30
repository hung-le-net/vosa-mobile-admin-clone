<?php

namespace App\Repositories\Staff;

use App\Repositories\IRepository;

interface IStaffRepository extends IRepository
{
    function searchName($query, $name);
}
