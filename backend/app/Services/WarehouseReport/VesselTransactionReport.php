<?php

namespace App\Services\WarehouseReport;

use App\Models\Good;
use App\Models\Partner;
use App\Models\Vessel;
use App\Models\Warehouse;
use App\Models\WVesselVoyage;
use App\Models\WWeighingSlip;
use Illuminate\Support\Facades\Log;

class VesselTransactionReport
{
    public function getData($request)
    {
        $vesselId                   = $request->get('vessel_id', null);
        $vessel                     = $vesselId ? Vessel::find($vesselId) : null;
        $wVesselVoyageIdFromRequest = $request->get('w_vessel_voyage_id', null);
        $vesselVoyage               = null;
        $partnerId                  = $request->get('partner_id', null);
        $goodId                     = $request->get('good_id', null);
        $warehouseId                = $request->get('warehouse_id', null);

        // Xử lý vessel voyage ids
        if ($wVesselVoyageIdFromRequest != null) {
            $wVesselVoyageIds = [$wVesselVoyageIdFromRequest];
            $vesselVoyage     = WVesselVoyage::find($wVesselVoyageIdFromRequest);
        } else if ($vesselId != null) {
            $wVesselVoyageIds = WVesselVoyage::where('vessel_id', $vesselId)->pluck('id')->toArray();
        } else {
            // Nếu không có vessel_id, lấy tất cả vessel voyage
            $wVesselVoyageIds = WVesselVoyage::pluck('id')->toArray();
        }
        // ]);

        $timeRange = $request->get('time_range');

        $start = \Carbon\Carbon::createFromFormat('Y-m-d', $timeRange[0])->startOfDay();
        $end   = \Carbon\Carbon::createFromFormat('Y-m-d', $timeRange[1])->endOfDay();

        // Tối ưu: Lấy dữ liệu trong khoảng thời gian
        $allWWeighingSlips = WWeighingSlip::with('good', 'goodQuality', 'wVesselVoyage', 'warehouse', 'partner')
            ->whereIn('w_vessel_voyage_id', $wVesselVoyageIds)
            ->whereBetween('weighing_date', [$start, $end])
            ->when($partnerId, function ($query, $partnerId) {
                return $query->where('partner_id', $partnerId);
            })
            ->when($goodId, function ($query, $goodId) {
                return $query->where('good_id', $goodId);
            })
            ->when($warehouseId, function ($query, $warehouseId) {
                return $query->where('warehouse_id', $warehouseId);
            })
            ->get();

        // Lấy dữ liệu đầu kỳ (trước thời gian bắt đầu) để tính tồn đầu kỳ
        $beginningBalanceSlips = WWeighingSlip::with('good', 'goodQuality', 'wVesselVoyage', 'warehouse', 'partner')
            ->whereIn('w_vessel_voyage_id', $wVesselVoyageIds)
            ->where('weighing_date', '<', $start)
            ->when($partnerId, function ($query, $partnerId) {
                return $query->where('partner_id', $partnerId);
            })
            ->when($goodId, function ($query, $goodId) {
                return $query->where('good_id', $goodId);
            })
            ->when($warehouseId, function ($query, $warehouseId) {
                return $query->where('warehouse_id', $warehouseId);
            })
            ->get();

        $dataGroup = [];

        foreach ($allWWeighingSlips as $wWeighingSlip) {
            $wVesselVoyageId = $wWeighingSlip->w_vessel_voyage_id;
            $goodIdd          = $wWeighingSlip->good_id;
            $goodQltyId      = $wWeighingSlip->good_quality_id;
            $warehouseIdd     = $wWeighingSlip->warehouse_id;
            $key             = $goodIdd . '-' . $goodQltyId . '-' . $warehouseIdd . '-' . $wVesselVoyageId;

            if (! isset($dataGroup[$key])) {
                // Tính tồn đầu kỳ từ dữ liệu đã lọc riêng
                $beginning_balance = $beginningBalanceSlips
                    ->where('good_id', $goodIdd)
                    ->where('good_quality_id', $goodQltyId)
                    ->where('w_vessel_voyage_id', $wVesselVoyageId)
                    ->where('warehouse_id', $warehouseIdd)
                    ->reduce(function ($carry, $slip) {
                        return $carry + ($slip->good_direction == 1 ? $slip->netweight : -$slip->netweight);
                    }, 0);

                // Không cần lọc lại theo thời gian vì đã lọc từ trước
                $importTotalWeight = $allWWeighingSlips
                    ->where('good_id', $goodIdd)
                    ->where('good_quality_id', $goodQltyId)
                    ->where('w_vessel_voyage_id', $wVesselVoyageId)
                    ->where('warehouse_id', $warehouseIdd)
                    ->where('good_direction', 1)
                    ->sum('netweight');

                $exportTotalWeight = $allWWeighingSlips
                    ->where('good_id', $goodIdd)
                    ->where('good_quality_id', $goodQltyId)
                    ->where('w_vessel_voyage_id', $wVesselVoyageId)
                    ->where('warehouse_id', $warehouseIdd)
                    ->where('good_direction', 2)
                    ->sum('netweight');

                $adjustment    = 0;
                $stockTransfer = 0;

                $dataGroup[$key] = [
                    'good_id'             => $goodIdd,
                    'good_name'           => $wWeighingSlip->good->name,
                    'vessel_voyage_id'    => $wVesselVoyageId,
                    'vessel_voyage_no'    => $wWeighingSlip->wVesselVoyage->voyage_no,
                    'warehouse_name'      => $wWeighingSlip->warehouse->name,
                    'good_quality_id'     => $goodQltyId,
                    'good_quality_name'   => $wWeighingSlip->goodQuality->name,
                    'warehouse_id'        => $warehouseIdd,
                    'import_total_weight' => $importTotalWeight,
                    'export_total_weight' => $exportTotalWeight,
                    'beginning_balance'   => $beginning_balance,
                    'adjustment'          => $adjustment,
                    'stock_transfer'      => $stockTransfer,
                    'ending_balance'      => $beginning_balance + $importTotalWeight - $exportTotalWeight + $adjustment,
                    'is_total'            => false,
                ];
            }
        }

        $finalData = collect($dataGroup)->values();

        // add no
        $finalData->transform(function ($item, $key) {
            $item['no'] = $key + 1;
            return $item;
        });

        // add total
        $finalData->push([
            'is_total'            => true,
            'no'                  => 'TỔNG CỘNG',
            'good_id'             => 0,
            'good_name'           => '',
            'vessel_voyage_id'    => 0,
            'vessel_voyage_no'    => '',
            'warehouse_name'      => '',
            'good_quality_id'     => 0,
            'good_quality_name'   => '',
            'warehouse_id'        => 0,
            'import_total_weight' => $finalData->sum('import_total_weight'),
            'export_total_weight' => $finalData->sum('export_total_weight'),
            'beginning_balance'   => $finalData->sum('beginning_balance'),
            'adjustment'          => $finalData->sum('adjustment'),
            'stock_transfer'      => $finalData->sum('stock_transfer'),
            'ending_balance'      => $finalData->sum('ending_balance'),
        ]);

        $filterOptions = [
            'vessel_id'          => $vesselId,
            'w_vessel_voyage_id' => $wVesselVoyageIdFromRequest != null ? $wVesselVoyageIdFromRequest : null,
            'time_range'         => $timeRange,
            'partner_id'         => $partnerId,
            'good_id'            => $goodId,
            'warehouse_id'       => $warehouseId,
        ];

        return [
            'tableDataBody'   => $finalData,
            'tableDataHeader' => [
                'reported_at'        => now()->format('Y-m-d H:i:s'),
                'start_date'         => $start->format('Y-m-d'),
                'end_date'           => $end->format('Y-m-d'),
                'vessel_name'        => $vessel?->name,
                'vessel_voyage_name' => $vesselVoyage?->voyage_no,
                'report_template_no' => 'BC-VOSA-07A',
                'partner_name'       => !empty($partnerId) ? Partner::find($partnerId)?->company_name : null,
                'good_name'          => !empty($goodId) ? Good::find($goodId)?->name : null,
                'warehouse_name'     => !empty($warehouseId) ? Warehouse::find($warehouseId)?->name : null,
            ],
            'filterOptions'   => $filterOptions,
        ];
    }
}
