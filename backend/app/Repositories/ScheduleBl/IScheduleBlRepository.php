<?php

namespace App\Repositories\ScheduleBl;

use App\Repositories\IRepository;

interface IScheduleBlRepository extends IRepository
{
    function createScheduleBl($data);
    function deleteBl($id);
}
