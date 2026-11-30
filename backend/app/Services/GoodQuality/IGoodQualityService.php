<?php

namespace App\Services\GoodQuality;

use App\Services\IService;

interface IGoodQualityService extends IService
{
    public function getListAsOption(): array;
}
