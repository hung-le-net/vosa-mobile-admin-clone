<?php

namespace App\Repositories\WTransportOrderExportDetail;

use App\Models\WTransportOrderExportDetail;
use App\Repositories\BaseRepository;
use App\Repositories\IRepository;
use App\Repositories\WTransportOrderExportDetail\IWTransportOrderExportDetailRepository;

class WTransportOrderExportDetailRepository extends BaseRepository implements IWTransportOrderExportDetailRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return WTransportOrderExportDetail::class;
    }

    public function deleteByTransportOrderId($request): bool
    {
        WTransportOrderExportDetail::where('w_transport_order_id', $request->w_transport_order_id)->delete();
        return true;
    }
}