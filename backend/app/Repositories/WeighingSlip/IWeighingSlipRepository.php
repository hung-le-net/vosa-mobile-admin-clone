<?php

namespace App\Repositories\WeighingSlip;

use App\Repositories\IRepository;

interface IWeighingSlipRepository extends IRepository
{
    function importWeighingSlip($data, $transportScheduleId);

    function updateTransportScheduleDetail($id, $transportScheduleDetailId);
}
