<?php

namespace App\Repositories\Vessel;

use App\Repositories\IRepository;

interface IVesselRepository extends IRepository
{
    function searchOwnerName($query, $name);
}
