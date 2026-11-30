<?php

namespace App\Services\Unit;

use App\Services\IService;

interface IUnitService extends IService
{
    public function getListAsOption(): array;
}
