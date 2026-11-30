<?php

namespace App\Repositories\WTransportOrder;

use App\Models\Partner;
use App\Models\WTransportOrder;
use App\Repositories\BaseRepository;

class WTransportOrderRepository extends BaseRepository implements IWTransportOrderRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return WTransportOrder::class;
    }

    public function getListAsOption($request)
    {
        $query = $this->getRepositoryModelClass()::query();
        $data = $query->with([
            'partner',
            'warehouse',
            'wVesselVoyage',
        ])->get();

        $options = [];

        foreach ($data as $item) {
            $options[] = [
                'label' => $item->order_code,
                'value' => $item->id,
                'good_direction' => (int) $item->good_direction,
                'owner_good_name' => $item->partner->company_name,
                'truck_adding' => $item->truck_adding,
                'counting_type' => $item->counting_type,
                'state' => $item->state,
                'warehouse_name' => $item->warehouse->name,
                'bol' => $item->declaration_number,
                'is_allowed_to_enter_quantity' => $item->is_allowed_to_enter_quantity,
                'ro' => $item->reference_code,
            ];
        }

        return $options;
    }

    public function searchWarehouseName($params, $query): mixed
    {
        $query = $query->whereHas('warehouse', function ($q) use ($params) {
            return $q->where('name', 'like', "%$params%");
        });

        return $query;
    }

    public function searchVesselVoyageNo($params, $query): mixed
    {
        $query = $query->whereHas('wVesselVoyage', function ($q) use ($params) {
            return $q->where('voyage_no', 'like', "%$params%");
        });

        return $query;
    }

    public function searchPartnerName($params, $query): mixed
    {
        $query = $query->whereHas('partner', function ($q) use ($params) {
            return $q->where('company_name', 'like', "%$params%");
        });

        return $query;
    }

    public function searchByVesselId($vesselId, $query): mixed
    {
        return $query->whereHas('wVesselVoyage', function ($q) use ($vesselId) {
            return $q->where('vessel_id', $vesselId);
        });
    }

    public function reportImportExportWweightingSlip($request)
    {
        // Query w_transport_orders with all necessary relationships
        $query = $this->getRepositoryModelClass()::query()
            ->with([
                'wTransportOrderImportDetails.good',
                'wTransportOrderImportDetails.goodQuality',
                'wTransportOrderExportDetails.warehouseGood.good',
                'wWeighingSlips.wBarge',
                'wWeighingSlips.goodQuality',
                'partner',
                'warehouse',
                'wVesselVoyage',
                'partnerOfShipOwnerWTransportOrderExport'
            ]);

        // Filter by order_date if date range is provided
        if (isset($request->time_range) && is_array($request->time_range) && count($request->time_range) == 2) {
            $startDate = $request->time_range[0];
            $endDate = $request->time_range[1];

            if ($startDate && $endDate) {
                // Convert dates to start of day and end of day to include all records on these dates
                $startDateTime = date('Y-m-d 00:00:00', strtotime($startDate));
                $endDateTime = date('Y-m-d 23:59:59', strtotime($endDate));
                $query->whereRaw('DATE(order_date) >= ?', [$startDateTime])
                    ->whereRaw('DATE(order_date) <= ?', [$endDateTime]);
            }
        }

        // Filter by good_direction if provided
        if (isset($request->good_direction)) {
            $query->where('good_direction', $request->good_direction);
        }

        // Filter by partner_id (owner_good_id) if provided
        if (isset($request->owner_good_id)) {
            $query->where('partner_id', $request->owner_good_id);
        }

        // Filter by partner_id in ship owner ids if provided
        if (isset($request->partner_id)) {
            $query->whereHas('partnerOfShipOwnerWTransportOrderExport', function ($subQuery) use ($request) {
                // Sử dụng LIKE thay vì JSON_CONTAINS
                $partnerId = $request->partner_id;
                // Tìm kiếm giá trị trong chuỗi JSON - kiểm tra các kiểu định dạng khác nhau
                $subQuery->where(function ($q) use ($partnerId) {
                    // Tìm kiếm chính xác số trong mảng
                    $q->whereRaw('ids_ship_owner LIKE ?', ['%[' . $partnerId . ',%'])
                        ->orWhereRaw('ids_ship_owner LIKE ?', ['%,' . $partnerId . ',%'])
                        ->orWhereRaw('ids_ship_owner LIKE ?', ['%,' . $partnerId . ']%'])
                        ->orWhereRaw('ids_ship_owner LIKE ?', ['%[' . $partnerId . ']%']);
                });
            });
        }

        if (isset($request->vessel_voyage) && $request->vessel_voyage !== '') {
            $query->where(function ($q) use ($request) {
                $q->whereHas('wVesselVoyage', function ($subQuery) use ($request) {
                    $subQuery->where('voyage_no', 'LIKE', '%' . $request->vessel_voyage . '%');
                })->orWhere('vessel_voyage_num', 'LIKE', '%' . $request->vessel_voyage . '%');
            });
        }

        // Get the filtered transport orders
        $transportOrders = $query->get();

        // Process data to separate by goods as requested
        $result = [];

        foreach ($transportOrders as $transportOrder) {
            if ($transportOrder->good_direction == 1) {
                // Import case - process import details
                if ($transportOrder->wTransportOrderImportDetails->isEmpty()) {
                    // If no import details, add the transport order with null good
                    $result[] = $this->formatTransportOrderData($transportOrder, null);
                } else {
                    // For each import detail, create a separate record
                    foreach ($transportOrder->wTransportOrderImportDetails as $importDetail) {
                        $result[] = $this->formatTransportOrderData($transportOrder, $importDetail->good, $importDetail);
                    }
                }
            } else {
                // Export case - process export details
                if ($transportOrder->wTransportOrderExportDetails->isEmpty()) {
                    // If no export details, add the transport order with null good
                    $result[] = $this->formatTransportOrderData($transportOrder, null);
                } else {
                    // For each export detail, create a separate record
                    foreach ($transportOrder->wTransportOrderExportDetails as $exportDetail) {
                        $good = $exportDetail->warehouseGood ? $exportDetail->warehouseGood->good : null;
                        $result[] = $this->formatTransportOrderData($transportOrder, $good, $exportDetail);
                    }
                }
            }
        }

        return $result;
    }

    /**
     * Helper function to format transport order data
     * 
     * @param WTransportOrder $transportOrder
     * @param Good|null $good
     * @param mixed $detail Import or export detail
     * @return array
     */
    private function formatTransportOrderData($transportOrder, $good, $detail = null)
    {
        $data = [
            'id' => $transportOrder->id,
            'order_code' => $transportOrder->order_code, //mã lệnh giao
            'order_date' => $transportOrder->order_date, //ngày lập hóa đơn
            'reference_code' => $transportOrder->reference_code, //số tham chiếu
            'good_direction' => $transportOrder->good_direction, //hướng hàng
            'total_weight' => $transportOrder->total_weight, //khối lượng vận đơn
            'transporter' => $transportOrder->transporter, //đơn vị vận tải
            'packing_type' => $transportOrder->packing_type, //loại đóng gói
            'counting_type' => $transportOrder->counting_type,
            'vessel_voyage_num' => $transportOrder->vessel_voyage_num, //số hiệu chuyến tàu xuất

            'partner' => $transportOrder->partner ? [
                'id' => $transportOrder->partner->id,
                'company_name' => $transportOrder->partner->company_name //chủ hàng
            ] : null,
            'warehouse' => $transportOrder->warehouse ? [
                'id' => $transportOrder->warehouse->id,
                'name' => $transportOrder->warehouse->name //kho hàng
            ] : null,
            'declaration_number' => $transportOrder->declaration_number, //số chứng từ

            // Add vessel voyage information
            'vessel_voyage' => $transportOrder->wVesselVoyage ? [
                'id' => $transportOrder->wVesselVoyage->id,
                'voyage_no' => $transportOrder->wVesselVoyage->voyage_no, //số hiệu chuyến tàu
                'vessel_name' => $transportOrder->wVesselVoyage->vessel ? $transportOrder->wVesselVoyage->vessel->name : null //tên tàu
            ] : null,

            // Add partner of ship owner for export orders
            'partner_of_ship_owner' => $transportOrder->partnerOfShipOwnerWTransportOrderExport ? (function () use ($transportOrder) {
                $ids = json_decode($transportOrder->partnerOfShipOwnerWTransportOrderExport->ids_ship_owner, true);

                return [
                    'id' => $transportOrder->partnerOfShipOwnerWTransportOrderExport->id,
                    'ids_ship_owner' => $ids,
                    'shipOwner' => \App\Models\Partner::whereIn('id', $ids)->get(['id', 'company_name'])->toArray(),
                ];
            })() : null,

            'good' => $good ? [
                'id' => $good->id,
                'name' => $good->name //tên hàng
            ] : null,
            'detail' => $detail ? [
                'id' => $detail->id,
                'total_weight' => $detail->total_weight, //khối lượng
                'packaging_num' => $detail->packaging_num, //số bao
                'packaging_weight' => $detail->packaging_weight, //khối lượng bao
                'note' => $detail->note, //ghi chú
                // Add good quality information for the detail
                'good_quality' => ($transportOrder->good_direction === '1')
                    ? (isset($detail->goodQuality) ? [
                        'id' => $detail->goodQuality->id,
                        'name' => $detail->goodQuality->name //chất lượng hàng
                    ] : null)
                    : ($detail->warehouseGood->good_quality_id ? [
                        'id' => $detail->warehouseGood->good_quality_id,
                        'name' => app(\App\Models\GoodQuality::class)->find($detail->warehouseGood->good_quality_id)->name ?? ''
                    ] : null)
            ] : null,
            'weighing_slips' => []
        ];

        // Add weighing slips data
        foreach ($transportOrder->wWeighingSlips as $slip) {
            // Only include slip if it matches the good ID (if we have a good)
            if (!$good || ($good && $slip->good_id == $good->id)) {
                $data['weighing_slips'][] = [
                    'id' => $slip->id,
                    'ro' => $slip->ro,
                    'slip_number' => $slip->slip_number, //số phiếu cân
                    // 'weighing_date' => $slip->weighing_date, //ngày cân
                    'netweight' => $slip->netweight, //đã giao trong cột dịch vụ
                    'grossweight' => $slip->grossweight, //khối lượng tổng
                    // 'car_plate' => $slip->car_plate, //biển số xe
                    // 'driver_name' => $slip->driver_name, //tên tài xế
                    // 'date_in' => $slip->date_in, //ngày vào
                    // 'date_out' => $slip->date_out, //ngày ra
                    // Add good quality information for the weighing slip
                    'good_quality' => isset($slip->goodQuality) ? [
                        'id' => $slip->goodQuality->id,
                        'name' => $slip->goodQuality->name //chất lượng hàng khi cân
                    ] : null,
                    // Add barge information if available
                    'barge' => isset($slip->wBarge) ? [
                        'id' => $slip->wBarge->id,
                        'name' => $slip->wBarge->name, //tên sà lan
                        'code' => $slip->wBarge->code //mã sà lan
                    ] : null
                ];
            }
        }

        return $data;
    }

    public function searchVesselVoyageNum($search)
    {
        $query = $this->getRepositoryModelClass()::query()
            ->where('vessel_voyage_num', '!=', '')
            ->where('vessel_voyage_num', '!=', null)
            ->where('vessel_voyage_num', 'LIKE', '%' . $search . '%')
            ->distinct()
            ->orderBy('vessel_voyage_num') // Sắp xếp theo thứ tự abc
            ->pluck('vessel_voyage_num')
            ->take(10) // Giới hạn 10 records
            ->map(function ($item) {
                return [
                    'label' => $item,
                    'value' => $item,
                ];
            });

        return $query;
    }
}
