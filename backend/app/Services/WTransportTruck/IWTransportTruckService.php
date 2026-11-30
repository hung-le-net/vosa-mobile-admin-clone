<?php

namespace App\Services\WTransportTruck;

use App\Services\IService;

interface IWTransportTruckService extends IService
{
    public function readDataFromExcelFile($file);

    public function validateDataImport($request);

    public function importFromExcel($request);
}
