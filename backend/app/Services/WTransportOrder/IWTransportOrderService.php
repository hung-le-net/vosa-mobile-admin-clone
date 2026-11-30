<?php

namespace App\Services\WTransportOrder;

use App\Services\IService;

interface IWTransportOrderService extends IService
{
    public function getListAsOption($request);
    public function reportImportExportWweightingSlip($request);
    public function searchVesselVoyageNum($search);
}
