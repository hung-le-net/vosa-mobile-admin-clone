<?php

namespace App\Services\WarehouseReport;

use App\Models\Good;
use App\Models\UndergroundWarehouse;
use App\Models\WWeighingSlip;
use App\Models\WTransportOrder;
use App\Models\Warehouse;
use App\Models\WarehouseGood;
use App\Models\WBarge;
use App\Models\WVesselVoyage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DeliveryDetailReportService
{
    public function getData($request)
    {
        $reportData = collect([]);
        $wTransportOrderId = $request->get('w_transport_order_id');
        $goodId = $request->get('good_id');
        $warehouseId = $request->get('warehouse_id');
        $partnerId = $request->get('partner_id');
        $ownerGoodId = $request->get('owner_good_id');
        $wVesselVoyageId = $request->get('w_vessel_voyage_id');
        $wBargeId = $request->get('w_barge_id');
        $ifShowDiffirence = false;
        $vessel_voyage_num = $request->get('vessel_voyage_num') ?? null;
        $goodDirectionRequest = $request->get('good_direction') ?? null;

        $voyage_no = null;
        if (isset($wVesselVoyageId)) {
            $voyage_no = WVesselVoyage::find($wVesselVoyageId)->voyage_no;
        } else {
            if (isset($wTransportOrderId)) {
                $voyage_no = WTransportOrder::find($wTransportOrderId)->wVesselVoyage->voyage_no;
            }
        }

        $timeRange = $request->get('time_range');
        if (is_string($timeRange)) {
            $timeRange = json_decode($timeRange, true);
        }

        $carPlate = $request->get('car_plate');
        $showChild = $request->get('show_child');
        $start = $timeRange ? Carbon::parse($timeRange[0])->format('Y-m-d H:i:s') : null;
        $end = $timeRange ? Carbon::parse($timeRange[1])->format('Y-m-d H:i:s') : null;
        $counter = 1;

        // ĐÂY LÀ PHẦN THAY ĐỔI QUAN TRỌNG: Thêm eager loading cho relationship wTransportOrder.vessel
        $wWeighingSlipsQuery = WWeighingSlip::with(['wTransportOrder.vessel', 'partner']);

        $goodDirection = '';
        $filterByWTransportOrder = false;

        if ($wTransportOrderId && $wTransportOrderId != "undefined") {
            $wTransportOrder = WTransportOrder::find($wTransportOrderId);

            // Sửa lại query để giữ eager loading
            $wWeighingSlipsQuery = WWeighingSlip::with('wTransportOrder.vessel')
                ->where('w_transport_order_id', $wTransportOrder->id)
                ->when($start, fn($query) => $query->where('weighing_date', '>=', $start))
                ->when($end, fn($query) => $query->where('weighing_date', '<=', $end));

            if ($wTransportOrder->good_direction == 1) {
                $goodDirection = 'Nhập kho';
            } else {
                $goodDirection = 'Xuất kho';
            }
            $filterByWTransportOrder = true;
        } else {
            $wWeighingSlipsQuery = WWeighingSlip::with('wTransportOrder.vessel')
                ->when($start, fn($query) => $query->where('weighing_date', '>=', $start))
                ->when($end, fn($query) => $query->where('weighing_date', '<=', $end));
        }

        if ($request->get('soda_product_export_report')) {
            $wWeighingSlipsQuery->where('packaging_num', '>', 0);
        }

        if ($showChild) {
            $wWeighingSlipsQuery->whereNotNull('parent_id');
        } else {
            $wWeighingSlipsQuery->whereNull('parent_id');
        }

        if ($goodId) {
            $wWeighingSlipsQuery->where('good_id', $goodId);
        }

        if ($warehouseId) {
            $wWeighingSlipsQuery->where('warehouse_id', $warehouseId);
        }

        if ($partnerId) {
            $wWeighingSlipsQuery->whereHas('partner', function ($query) use ($partnerId) {
                $query->where('company_name', 'like', '%' . $partnerId . '%');
            });
        }

        if ($ownerGoodId) {
            $wWeighingSlipsQuery->where('owner_good_id', $ownerGoodId);
        }

        if ($wVesselVoyageId) {
            $wWeighingSlipsQuery->where('w_vessel_voyage_id', $wVesselVoyageId);
        }

        if ($carPlate) {
            $wWeighingSlipsQuery->where('car_plate', 'like', '%' . $carPlate . '%');
        }

        if ($wBargeId) {
            $wWeighingSlipsQuery->where('w_barge_id', $wBargeId);
        }

        // Chỉ lọc good_direction khi giá trị là 1 hoặc 2, còn lại thì không lọc (lấy cả nhập và xuất)
        if ($goodDirectionRequest) {
            $wWeighingSlipsQuery->where('good_direction', $goodDirectionRequest);
        }

        if ($request->get('vessel_voyage_num') && $request->get('vessel_voyage_num') != '') {
            $wWeighingSlipsQuery->whereHas('wTransportOrder', function ($query) use ($request) {
                $query->where('vessel_voyage_num', 'like', '%' . $request->get('vessel_voyage_num') . '%');
            });
        }

        if ($request->get('type_transport')) {
            if ($request->get('type_transport') == '1') {
                // Lấy các record không có WBarge
                $wWeighingSlipsQuery->whereNull('w_barge_id');
            } elseif ($request->get('type_transport') == '2') {
                // Lấy các record có WBarge
                $wWeighingSlipsQuery->whereNotNull('w_barge_id');
            }
        }

        $wWeighingSlips = $wWeighingSlipsQuery->orderBy('weighing_date', 'desc')->get();
        foreach ($wWeighingSlips as $wWeighingSlip) {
            $good = Good::find($wWeighingSlip->good_id);
            $WBarge = WBarge::find($wWeighingSlip->w_barge_id) ?? '';
            $undergroundWarehouse = UndergroundWarehouse::find($wWeighingSlip->underground_warehouse_id) ?? '';

            if ($wWeighingSlip->wTransportOrder->is_allowed_to_enter_quantity) {
                $ifShowDiffirence = true;
            }

            if (!$filterByWTransportOrder) {
                $wTransportOrder = WTransportOrder::find($wWeighingSlip->w_transport_order_id);
                if ($wTransportOrder->good_direction == 1) {
                    $goodDirection = 'Nhập kho';
                } else {
                    $goodDirection = 'Xuất kho';
                }
            }

            $data = [
                'no' => $counter,
                ...$wWeighingSlip->toArray(),
                'weighing_date_formated' => Carbon::parse($wWeighingSlip->weighing_date)->format('d/m/Y'),
                'time_in' => Carbon::parse($wWeighingSlip->date_in)->format('H:i:s'),
                'time_out' => Carbon::parse($wWeighingSlip->date_out)->format('H:i:s'),
                'product_path' => $goodDirection,
                'warehouse_bl' => $wWeighingSlip->wTransportOrder->warehouse->name,
                'car_plate' => $wWeighingSlip->carPlate ? $wWeighingSlip->carPlate->car_plate : $wWeighingSlip->car_plate,
                'packaging_weight' => round($wWeighingSlip->packaging_num * $wWeighingSlip->packaging_weight, 2),
                'voyage_no' => $wWeighingSlip->wVesselVoyage->voyage_no,
                'vessel_voyage_num' => $wWeighingSlip->wTransportOrder->vessel_voyage_num ?? '',
                'owner_good_name' => $wWeighingSlip->ownerGood?->company_name,
                'customer_name' => $wWeighingSlip->partner?->company_name,
                'delivered' => $wWeighingSlip->delivered,
                'discharged' => 0,
                'different_weight' => round(abs($wWeighingSlip->delivered - $wWeighingSlip->netweight), 2),
                'grossweight' => round($wWeighingSlip->grossweight, 2),
                'tareweight' => round($wWeighingSlip->tareweight, 2),
                'netweight' => round($wWeighingSlip->netweight, 2),
                'packaging_num' => $wWeighingSlip->packaging_num,
                'package_type' => $wWeighingSlip->packaging_num . ' Bịch',
                'good' => $good ? $good->toArray() : null,
                'WBarge' => $WBarge ? $WBarge->toArray() : null,
                'underground_warehouse' => $undergroundWarehouse ? $undergroundWarehouse->toArray() : null,
                'vessel_voyage_num' => $wWeighingSlip?->wTransportOrder?->vessel_voyage_num,
            ];

            $reportData->push($data);
            $counter++;
        }

        $subtotal = [
            'no' => 'TỔNG CỘNG',
            'is_subtotal' => true,
            'in_weight' => round($reportData->sum('in_weight'), 2),
            'tareweight' => round($reportData->sum('tareweight'), 2),
            'out_weight' => round($reportData->sum('out_weight'), 2),
            'netweight' => round($reportData->sum('netweight'), 2),
            'delivered' => round($reportData->sum('delivered'), 2),
            'different_weight' => round($reportData->sum('different_weight'), 2),
            'package_type' => $reportData->sum('packaging_num') . ' Bịch',
            'packaging_num' => $reportData->sum('packaging_num'),
        ];

        $reportData->push($subtotal);

        $filterOptions = [
            'car_plate' => $carPlate,
            'w_transport_order_id' => $wTransportOrderId,
            'good_id' => $goodId,
            'warehouse_id' => $warehouseId,
            'partner_id' => $partnerId,
            'owner_good_id' => $ownerGoodId,
            'w_vessel_voyage_id' => $wVesselVoyageId,
            'vessel_voyage_num' => $vessel_voyage_num,
            'w_barge_id' => $wBargeId,
            'good_direction' => $goodDirectionRequest,
        ];

        if ($timeRange !== null) {
            $filterOptions['time_range'] = json_encode($timeRange);
        }

        $filterQueryString = http_build_query($filterOptions);
        return [
            'tableDataBody' => $reportData,
            'tableDataHeader' => [
                'timeReport' => date('H:i \\n\\gà\\y d/m/Y'),
                'timeFilterStart' => $start ? Carbon::parse($start)->format('d/m/Y H:i') : null,
                'timeFilterEnd' => $end ? Carbon::parse($end)->format('d/m/Y H:i') : null,
                'voyageNo' => $voyage_no,
                'report_template_no' => 'BC-VOSA-06',
                'vesselVoyageNum' => $vessel_voyage_num,
            ],
            'filterOptions' => $filterQueryString,
            'ifShowDiffirence' => $ifShowDiffirence
        ];
    }
}
