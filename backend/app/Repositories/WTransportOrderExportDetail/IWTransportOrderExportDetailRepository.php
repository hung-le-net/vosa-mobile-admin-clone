<?php

namespace App\Repositories\WTransportOrderExportDetail;

use App\Repositories\IRepository;
use Illuminate\Http\Request;

interface IWTransportOrderExportDetailRepository extends IRepository 
{
    function deleteByTransportOrderId(Request $request): bool; 
}
