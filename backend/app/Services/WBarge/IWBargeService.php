<?php

namespace App\Services\WBarge;

use App\Services\IService;

interface IWBargeService extends IService
{
    public function getBargesByTransportOrderId($wTransportOrderId);
}
