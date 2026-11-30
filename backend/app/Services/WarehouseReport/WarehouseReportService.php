<?php

namespace App\Services\WarehouseReport;

use App\Models\WTransportOrder;
use App\Services\WarehouseReport\DeliveryDetailReportService;
use App\Services\WarehouseReport\WTransportTruckReportService;
use App\Services\WarehouseReport\WarehouseCustomerStats;
use App\Services\WarehouseReport\WarehouseTimeStats;
use App\Services\WarehouseReport\WarehouseReportByItemType;

class WarehouseReportService extends \App\Services\BaseService implements IWarehouseReportService
{
    public function __construct(
        private DeliveryDetailReportService $deliveryDetailReportService,
        private VesselTransactionReport $vesselTransactionReport,
        private WarehouseStatusReport $warehouseStatusReport,
        private WTransportTruckReportService $WTransportTruckReportService,
        private WarehouseCustomerStats $warehouseCustomerStats,
        private WarehouseTimeStats $warehouseTimeStats,
        private WarehouseReportByItemType $warehouseReportByItemType
    ) {}

    public function getDeliveryDetailReport($request)
    {
        return $this->deliveryDetailReportService->getData($request);
    }

    public function getWTransportTruckReport($request)
    {
        return $this->WTransportTruckReportService->getData($request);
    }

    public function getWTransportOrderOptions($request)
    {
        // $name = $request->get('name');
        $wTransportOrders = WTransportOrder::all();
        $wTransportOrdersOptions = collect([]);
        foreach ($wTransportOrders as $wTransportOrder) {
            $vesselVoyage = $wTransportOrder->wVesselVoyage;
            $vesselName = $vesselVoyage && $vesselVoyage->vessel ? $vesselVoyage->vessel->name : 'N/A';
            $voyageNo = $vesselVoyage ? $vesselVoyage->voyage_no : 'N/A';
            $wTransportOrdersOptions->push([
                'label' => $wTransportOrder->order_code . " | " . $vesselName . " | " . $voyageNo,
                'value' => $wTransportOrder->id,
            ]);
        }
        return $wTransportOrdersOptions;
    }

    public function getWarehouseStatusReport($request)
    {
        return $this->warehouseStatusReport->getData($request);
    }

    public function getVesselTransactionReport($request)
    {
        return $this->vesselTransactionReport->getData($request);
    }

    public function getWarehouseCustomerStats($request)
    {
        return $this->warehouseCustomerStats->getData($request);
    }

    public function getWarehouseTimeStats($request)
    {
        return $this->warehouseTimeStats->getData($request);
    }

    public function getWarehouseReportByItemType($request)
    {
        return $this->warehouseReportByItemType->getData($request);
    }
}
