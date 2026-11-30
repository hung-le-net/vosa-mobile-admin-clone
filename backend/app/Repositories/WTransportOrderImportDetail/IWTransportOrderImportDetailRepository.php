<?php

namespace App\Repositories\WTransportOrderImportDetail;

use App\Repositories\IRepository;
use Illuminate\Http\Request;

interface IWTransportOrderImportDetailRepository extends IRepository 
{
    function deleteByTransportOrderId(Request $request): bool; 
}
