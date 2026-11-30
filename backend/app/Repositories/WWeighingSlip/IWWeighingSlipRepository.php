<?php

namespace App\Repositories\WWeighingSlip;

use App\Repositories\IRepository;

interface IWWeighingSlipRepository extends IRepository
{
    function searchVesselId($query, $vesselId);
    function searchWVesselVoyageId($query, $wVesselVoyageId);
    function inventoryInOutLog($request);
}
