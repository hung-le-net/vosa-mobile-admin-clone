<?php

namespace App\Services\Good;

use App\Services\IService;

interface IGoodService extends IService
{
    public function getListAsOption(): array;
}
