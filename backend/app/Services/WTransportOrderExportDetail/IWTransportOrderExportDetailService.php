<?php

namespace App\Services\WTransportOrderExportDetail;

use App\Services\IService;
use Illuminate\Http\Request;

interface IWTransportOrderExportDetailService extends IService 
{
    function deleteByTransportOrderId(Request $request): bool;
}
