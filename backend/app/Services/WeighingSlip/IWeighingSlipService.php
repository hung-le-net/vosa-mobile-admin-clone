<?php

namespace App\Services\WeighingSlip;

use App\Services\IService;

interface IWeighingSlipService extends IService
{
    public function importWeighingSlipFromExcel($uploadedFile);
    public function exportWeighingSlipExcelTemplate($request);
    public function getCustomerOptionsByScheduleBlId($scheduleBlId, $voyageBargeId);
}
