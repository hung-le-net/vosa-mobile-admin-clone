<?php

namespace App\Services\WarehouseReport;

use App\Models\Good;
use App\Models\Partner;
use App\Models\Warehouse;
use App\Models\WWeighingSlip;

class WarehouseCustomerStats
{
    public function getData($request)
    {
        $timeRange = $request->get('time_range');
        $warehouseIdFromRequest = $request->get('warehouse_id');

        // Validate input
        if (!$timeRange || !is_array($timeRange) || count($timeRange) !== 2) {
            return [
                'success' => false,
                'message' => 'time_range is required and must be an array with 2 elements [start, end]'
            ];
        }

        // Parse thời gian
        try {
            // Xử lý cả format Y-m-d H:i, Y-m-d\TH:i, và Y-m-d
            $startFormat = 'Y-m-d H:i';
            $endFormat = 'Y-m-d H:i';

            // Nếu chỉ có ngày (Y-m-d), thêm thời gian mặc định
            if (strlen($timeRange[0]) === 10) {
                $timeRange[0] = $timeRange[0] . ' 00:00';
            }
            if (strlen($timeRange[1]) === 10) {
                $timeRange[1] = $timeRange[1] . ' 23:59';
            }

            // Nếu có T separator, thay bằng space
            $timeRange[0] = str_replace('T', ' ', $timeRange[0]);
            $timeRange[1] = str_replace('T', ' ', $timeRange[1]);

            $start = \Carbon\Carbon::createFromFormat($startFormat, $timeRange[0]);
            $end = \Carbon\Carbon::createFromFormat($endFormat, $timeRange[1]);
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Invalid time format. Expected Y-m-d, Y-m-d H:i, or Y-m-d\TH:i',
                'error' => $e->getMessage()
            ];
        }

        // Lấy thông tin kho
        $warehouse = null;
        if ($warehouseIdFromRequest) {
            $warehouse = Warehouse::find($warehouseIdFromRequest);
        }

        // Lấy tất cả weighing slips theo điều kiện
        $weighingSlips = WWeighingSlip::with(['good', 'partner', 'warehouse'])
            ->when($warehouseIdFromRequest, function ($query) use ($warehouseIdFromRequest) {
                $query->where('warehouse_id', $warehouseIdFromRequest);
            })
            ->whereHas('partner') // Chỉ lấy những record có partner
            ->where(function ($query) use ($start, $end) {
                $query->where(function ($subQuery) use ($start, $end) {
                    // Hàng nhập trong khoảng thời gian
                    $subQuery->where('good_direction', 1)
                        ->whereBetween('weighing_date', [$start, $end]);
                })->orWhere(function ($subQuery) use ($start, $end) {
                    // Hàng xuất trong khoảng thời gian
                    $subQuery->where('good_direction', 2)
                        ->whereBetween('weighing_date', [$start, $end]);
                });
            })
            ->get();

        // Group theo partner và tính tổng nhập/xuất
        $customerStats = $weighingSlips->groupBy('partner_id')
            ->map(function ($slips, $partnerId) {
                $partner = $slips->first()->partner;

                $importTotal = $slips
                    ->where('good_direction', 1)
                    ->sum('netweight');

                $exportTotal = $slips
                    ->where('good_direction', 2)
                    ->sum('netweight');

                return [
                    'partner_id' => $partnerId,
                    'partner_name' => $partner ? $partner->company_name : 'Unknown',
                    'import_total' => $importTotal,
                    'export_total' => $exportTotal,
                    'total' => $importTotal + $exportTotal,
                ];
            })
            ->values()
            ->sortByDesc('total')
            ->values();

        // Tính tổng tất cả
        $grandTotal = [
            'import_total' => $customerStats->sum('import_total'),
            'export_total' => $customerStats->sum('export_total'),
            'total' => $customerStats->sum('total'),
        ];

        // Chuẩn bị data cho chart
        $chartData = $customerStats->map(function ($stat) {
            return [
                'name' => $stat['partner_name'],
                'import' => $stat['import_total'],
                'export' => $stat['export_total'],
                'total' => $stat['total'],
            ];
        });

        return [
            'success' => true,
            'data' => [
                'customer_stats' => $customerStats,
                'chart_data' => $chartData,
                'grand_total' => $grandTotal,
                'filter_info' => [
                    'warehouse_name' => $warehouse ? $warehouse->name : 'Tất cả kho',
                    'start_date' => $start->format('Y-m-d H:i'),
                    'end_date' => $end->format('Y-m-d H:i'),
                    'warehouse_id' => $warehouseIdFromRequest,
                ]
            ]
        ];
    }
}
