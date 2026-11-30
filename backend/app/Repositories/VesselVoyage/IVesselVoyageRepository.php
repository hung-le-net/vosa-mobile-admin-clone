<?php

namespace App\Repositories\VesselVoyage;

use App\Repositories\IRepository;

interface IVesselVoyageRepository extends IRepository
{
    function searchVesselName($query, $name);
    function searchTransportScheduleId($query, $id);
}
