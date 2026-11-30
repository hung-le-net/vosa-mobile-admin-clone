<?php

namespace App\Services\WarehouseDashboard;

use App\Repositories\WTransportOrder\IWTransportOrderRepository;
use App\Models\WTransportOrder;
use App\Models\WWeighingSlip;
use Illuminate\Support\Facades\DB;

class WarehouseDashboardService extends \App\Services\BaseService implements IWarehouseDashboardService
{
    public function __construct() {}

    public function getDashboardData()
    {
        $transportOrderImports = WTransportOrder::where('state', 1)->where('good_direction', '1')->get();

        $totalImportedNetweight = 0;
        $totalImportedDelivered = 0;
        foreach ($transportOrderImports as $transportOrderImport) {
            $totalImportedNetweight += WWeighingSlip::where('w_transport_order_id', $transportOrderImport->id)->sum('netweight');
            $totalImportedDelivered += WWeighingSlip::where('w_transport_order_id', $transportOrderImport->id)->sum('delivered');
        }

        $transportOrderExports = WTransportOrder::where('state', 1)->where('good_direction', '2')->get();
        $totalExportedNetweight = 0;
        $totalExportedDelivered = 0;
        foreach ($transportOrderExports as $transportOrderExport) {
            $totalExportedNetweight += WWeighingSlip::where('w_transport_order_id', $transportOrderExport->id)->sum('netweight');
            $totalExportedDelivered += WWeighingSlip::where('w_transport_order_id', $transportOrderExport->id)->sum('delivered');
        }

        $data = [
            'numberOfImportTransportOrder' => $transportOrderImports->count(),
            'numberOfExportTransportOrder' => $transportOrderExports->count(),
            'totalImportedNetWeight' => $totalImportedNetweight,
            'totalImportedDelivered' => $totalImportedDelivered,
            'totalExportedNetWeight' => $totalExportedNetweight,
            'totalExportedDelivered' => $totalExportedDelivered,
            'totalWeightImport' => $transportOrderImports->sum('total_weight'),
            'totalWeightExport' => $transportOrderExports->sum('total_weight'),
        ];

        return $data;
    }
}
