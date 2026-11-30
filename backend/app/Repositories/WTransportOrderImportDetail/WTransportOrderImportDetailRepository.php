<?php

namespace App\Repositories\WTransportOrderImportDetail;

use App\Models\WTransportOrderImportDetail;
use App\Repositories\BaseRepository;
use App\Repositories\IRepository;
use App\Repositories\WTransportOrderImportDetail\IWTransportOrderImportDetailRepository;

class WTransportOrderImportDetailRepository extends BaseRepository implements IWTransportOrderImportDetailRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return WTransportOrderImportDetail::class;
    }

    public function deleteByTransportOrderId($request): bool
    {
        WTransportOrderImportDetail::where('w_transport_order_id', $request->w_transport_order_id)->delete();
        return true;
    }
}