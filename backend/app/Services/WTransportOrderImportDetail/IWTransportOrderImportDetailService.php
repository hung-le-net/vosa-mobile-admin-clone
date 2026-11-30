<?php

namespace App\Services\WTransportOrderImportDetail;

use App\Services\IService;
use Illuminate\Http\Request;

interface IWTransportOrderImportDetailService extends IService 
{
    function deleteByTransportOrderId(Request $request): bool;
}
