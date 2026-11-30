<?php
namespace App\Services\WarehouseReport;

use App\Models\Good;
use App\Models\Vessel;
use App\Models\Warehouse;
use App\Models\WVesselVoyage;
use App\Models\WWeighingSlip;

class WarehouseStatusReport
{
    public function getData($request)
    {
        $timeRange              = $request->get('time_range');
        $warehouseIdFromRequest = $request->get('warehouse_id');
        $goodIdFromRequest      = $request->get('good_id');
        $vesselIdFromRequest    = $request->get('vessel_id');
        $wVesselVoyageIdFromRequest = $request->get('w_vessel_voyage_id');

        $wVesselVoyageIds       = [];
        $vessel = null;
        $wVesselVoyage = null;
        if ($vesselIdFromRequest) {
            $vessel = Vessel::find($vesselIdFromRequest);
            $wVesselVoyageIds = WVesselVoyage::where('vessel_id', $vesselIdFromRequest)->get()->pluck('id');
        }
        if ($wVesselVoyageIdFromRequest) {
           $wVesselVoyage = WVesselVoyage::find($wVesselVoyageIdFromRequest);
        }

        $allWarehouses = \App\Models\Warehouse::with(['warehouseGoods', 'warehouseGoods.good', 'warehouseGoods.goodQuality', 'warehouseGoods.vesselVoyage'])
        ->when($warehouseIdFromRequest, fn($query) => $query->where('id', $warehouseIdFromRequest))
        ->when($vesselIdFromRequest, fn($query) => $query->whereHas('warehouseGoods', fn($query) => $query->whereIn('w_vessel_voyage_id', $wVesselVoyageIds)))
        ->when($wVesselVoyageIdFromRequest, fn($query) => $query->whereHas('warehouseGoods', fn($query) => $query->where('w_vessel_voyage_id', $wVesselVoyageIdFromRequest)))
        ->get();

        $start = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $timeRange[0]);
        $end   = \Carbon\Carbon::createFromFormat('Y-m-d H:i', $timeRange[1]);

        $allWWeighingSlips = WWeighingSlip::with('good', 'goodQuality', 'wVesselVoyage', 'warehouse')
            ->when($goodIdFromRequest, function ($query) use ($goodIdFromRequest) {
                $query->where('good_id', $goodIdFromRequest);
            })
            ->get();

        $dataGroup = [];

        foreach ($allWarehouses as $warehouse) {
            $warehouseId = $warehouse->id;

            if (! isset($dataGroup[$warehouseId])) {
                $allWarehouseGood = $warehouse->warehouseGoods
                ->when($vesselIdFromRequest, fn($query) => $query->whereIn('w_vessel_voyage_id', $wVesselVoyageIds))
                ->when($wVesselVoyageIdFromRequest, fn($query) => $query->where('w_vessel_voyage_id', $wVesselVoyageIdFromRequest));
                if ($goodIdFromRequest) {
                    $allWarehouseGood = $allWarehouseGood->where('good_id', $goodIdFromRequest);
                }

                foreach ($allWarehouseGood as $warehouseGood) {
                    $wVesselVoyageId = $warehouseGood->w_vessel_voyage_id;
                    $goodId          = $warehouseGood->good_id;
                    $goodUnitId      = $warehouseGood->good_unit_id;
                    $packagingUnitId = $warehouseGood->packaging_unit_id;
                    $partnerId       = $warehouseGood->partner_id;
                    $goodQualityId   = $warehouseGood->good_quality_id;

                    $key = $warehouseId . '_' . $wVesselVoyageId . '_' . $goodId . '_' . $goodUnitId . '_' . $packagingUnitId . '_' . $partnerId;

                    if (! isset($dataGroup[$warehouseId][$key])) {
                        $beginning_balance = $allWWeighingSlips
                            ->where('good_id', $goodId)
                            // ->where('good_quality_id', $goodQualityId)
                            ->where('owner_good_id', $partnerId)
                            ->where('w_vessel_voyage_id', $wVesselVoyageId)
                            ->where('warehouse_id', $warehouseId)
                            ->filter(function ($slip) use ($start) {
                                return $slip->weighing_date <= $start;
                            })
                            ->reduce(function ($carry, $slip) {
                                return $carry + ($slip->good_direction == 1 ? $slip->netweight : -$slip->netweight);
                            }, 0);

                        $importTotalWeight = $allWWeighingSlips
                            ->where('good_id', $goodId)->where('owner_good_id', $partnerId)

                            // ->where('good_quality_id', $goodQualityId)
                            ->where('w_vessel_voyage_id', $wVesselVoyageId)
                            ->where('warehouse_id', $warehouseId)
                            ->where('good_direction', 1)
                            ->filter(function ($slip) use ($start, $end) {
                                $weighingDate = \Carbon\Carbon::parse($slip->weighing_date);
                                return $weighingDate >= $start && $weighingDate <= $end;
                            })
                            ->sum('netweight');

                        $exportTotalWeight = $allWWeighingSlips
                            ->where('good_id', $goodId)
                            ->where('owner_good_id', $partnerId)

                            // ->where('good_quality_id', $goodQualityId)
                            ->where('w_vessel_voyage_id', $wVesselVoyageId)
                            ->where('warehouse_id', $warehouseId)
                            ->where('good_direction', 2)
                            ->filter(function ($slip) use ($start, $end) {
                                $weighingDate = \Carbon\Carbon::parse($slip->weighing_date);
                                return $weighingDate >= $start && $weighingDate <= $end;
                            })
                            ->sum('netweight');

                        $adjustment = 0;

                        $stockTransfer = 0;

                        $dataGroup[$warehouseId][$key] = [
                            'good_id'             => $goodId,
                            'good_name'           => $warehouseGood->good->name,
                            'vessel_voyage_id'    => $wVesselVoyageId,
                            'vessel_voyage_no'    => $warehouseGood->vesselVoyage->voyage_no,
                            'warehouse_name'      => $warehouse->name,
                            'good_quality_id'     => $goodQualityId,
                            'good_quality_name'   => $warehouseGood->goodQuality->name,
                            'warehouse_id'        => $warehouseId,
                            'import_total_weight' => $importTotalWeight,
                            'export_total_weight' => $exportTotalWeight,
                            'beginning_balance'   => $beginning_balance,
                            'adjustment'          => $adjustment,
                            'stock_transfer'      => $stockTransfer,
                            'partner_id'          => $partnerId,
                            'partner_name'        => $warehouseGood->partner->company_name,
                            'ending_balance'      => $beginning_balance + $importTotalWeight - $exportTotalWeight + $adjustment,
                            'is_total'            => false,
                            'is_subtotal'         => false,
                        ];
                    }
                }

            }
        }

        $finalData  = collect([]);
        $grandTotal = [
            'beginning_balance'   => 0,
            'import_total_weight' => 0,
            'export_total_weight' => 0,
            'adjustment'          => 0,
            'stock_transfer'      => 0,
            'ending_balance'      => 0,
        ];

        $rowNumber = 1; // Initialize row number counter

// Process each warehouse and add items + subtotals
        foreach ($dataGroup as $warehouseId => $warehouseData) {
            $warehouseSubtotal = [
                'beginning_balance'   => 0,
                'import_total_weight' => 0,
                'export_total_weight' => 0,
                'adjustment'          => 0,
                'stock_transfer'      => 0,
                'ending_balance'      => 0,
            ];

            $warehouseName = '';

            // Add regular items and calculate subtotal
            foreach ($warehouseData as $key => $item) {
                $warehouseName = $item['warehouse_name'];

                // Add row number to regular items
                $item['no'] = $rowNumber++;
                $finalData->push($item);

                // Accumulate subtotals
                $warehouseSubtotal['beginning_balance'] += $item['beginning_balance'];
                $warehouseSubtotal['import_total_weight'] += $item['import_total_weight'];
                $warehouseSubtotal['export_total_weight'] += $item['export_total_weight'];
                $warehouseSubtotal['adjustment'] += $item['adjustment'];
                $warehouseSubtotal['stock_transfer'] += $item['stock_transfer'];
                $warehouseSubtotal['ending_balance'] += $item['ending_balance'];
            }

            // Add subtotal row for the warehouse
            $finalData->push([
                'no'                  => 'TỔNG LƯỢNG HÀNG TRONG KHO: ' . $warehouseName,
                'good_id'             => null,
                'good_name'           => '',
                'vessel_voyage_id'    => null,
                'vessel_voyage_no'    => '',
                'warehouse_name'      => $warehouseName,
                'good_quality_id'     => null,
                'good_quality_name'   => '',
                'warehouse_id'        => $warehouseId,
                'import_total_weight' => $warehouseSubtotal['import_total_weight'],
                'export_total_weight' => $warehouseSubtotal['export_total_weight'],
                'beginning_balance'   => $warehouseSubtotal['beginning_balance'],
                'adjustment'          => $warehouseSubtotal['adjustment'],
                'stock_transfer'      => $warehouseSubtotal['stock_transfer'],
                'ending_balance'      => $warehouseSubtotal['ending_balance'],
                'is_total'            => false,
                'is_subtotal'         => true,
                'partner_id'          => null,
                'partner_name'        => '',
            ]);

            // Accumulate grand totals
            $grandTotal['beginning_balance'] += $warehouseSubtotal['beginning_balance'];
            $grandTotal['import_total_weight'] += $warehouseSubtotal['import_total_weight'];
            $grandTotal['export_total_weight'] += $warehouseSubtotal['export_total_weight'];
            $grandTotal['adjustment'] += $warehouseSubtotal['adjustment'];
            $grandTotal['stock_transfer'] += $warehouseSubtotal['stock_transfer'];
            $grandTotal['ending_balance'] += $warehouseSubtotal['ending_balance'];
        }

        $finalData->push([
            'no'                  => 'TỔNG LƯỢNG HÀNG TẤT CẢ CÁC KHO',
            'good_id'             => null,
            'good_name'           => '',
            'vessel_voyage_id'    => null,
            'vessel_voyage_no'    => '',
            'warehouse_name'      => '',
            'good_quality_id'     => null,
            'good_quality_name'   => '',
            'warehouse_id'        => null,
            'import_total_weight' => $grandTotal['import_total_weight'],
            'export_total_weight' => $grandTotal['export_total_weight'],
            'beginning_balance'   => $grandTotal['beginning_balance'],
            'adjustment'          => $grandTotal['adjustment'],
            'stock_transfer'      => $grandTotal['stock_transfer'],
            'ending_balance'      => $grandTotal['ending_balance'],
            'is_total'            => true,
            'is_subtotal'         => false,
            'partner_id'          => null,
            'partner_name'        => '',
        ]);

        $filterOptions = [
            'time_range'   => $timeRange,
            'good_id'      => $goodIdFromRequest,
            'warehouse_id' => $warehouseIdFromRequest,
            'vessel_id'    => $vesselIdFromRequest,
            'w_vessel_voyage_id' => $wVesselVoyageIdFromRequest
        ];

        $echartsDataByWarehouse = $finalData->filter(function ($item) {
            return $item['is_subtotal'] === true;
        })->map(function ($item) {
            return [
                'name'  => $item['warehouse_name'] . ' - ' . number_format($item['ending_balance'], 3) . ' kg',
                'value' => $item['ending_balance'],
            ];
        })->values()->toArray();

        $echartsDataByGood = $finalData->filter(function ($item) {
            return ! $item['is_subtotal'] && ! $item['is_total']; // Only regular rows, exclude subtotals and totals
        })->groupBy('good_id')                              // Group by good_id
            ->map(function ($items, $goodId) {
                $totalEndingBalance = $items->sum('ending_balance'); // Sum the ending balances for each good
                $goodName           = $items->first()['good_name'];  // Get the good name from the first item
                return [
                    'name'  => $goodName . ' - ' . number_format($totalEndingBalance, 3) . ' kg',
                    'value' => $totalEndingBalance,
                ];
            })->values()->toArray();

        return [
            'tableDataBody'          => $finalData,
            'tableDataHeader'        => [
                'vessel_voyage_name' => $wVesselVoyage ? $wVesselVoyage->voyage_no : null,
                'vessel_name'        => $vessel ? $vessel->name : null,
                'start_date'         => $start->format('Y-m-d H:i'),
                'end_date'           => $end->format('Y-m-d H:i'),
                'good_name'          => $goodIdFromRequest ? Good::find($goodIdFromRequest)->name : null,
                'warehouse_name'     => $warehouseIdFromRequest ? Warehouse::find($warehouseIdFromRequest)->name : null,
                'report_template_no' => 'BC-VOSA-07D',
                'reported_at'        => now()->format('Y-m-d H:i:s'),
            ],
            'filterOptions'          => $filterOptions,
            'echartsDataByWarehouse' => $echartsDataByWarehouse,
            'echartsDataByGood'      => $echartsDataByGood,
        ];

    }
}
