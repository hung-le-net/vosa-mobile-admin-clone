<?php

namespace App\Repositories\WTransportOrder;

use App\Repositories\IRepository;

interface IWTransportOrderRepository extends IRepository
{
    public function getListAsOption($request);
    public function searchWarehouseName($params, $query): mixed;
    public function searchVesselVoyageNo($params, $query): mixed;
    public function searchPartnerName($params, $query): mixed;
    public function searchByVesselId($params, $query): mixed;
    public function reportImportExportWweightingSlip($request);
    public function searchVesselVoyageNum($search);
}
