<?php

namespace App\Services\Partner;

use App\Services\IService;

interface IPartnerService extends IService
{
    public function getListAsOption(): array;
}
