<?php

namespace App\Services\WarehouseReport;

use App\Models\WWeighingSlip;
use App\Models\Partner;
use App\Models\Warehouse;
use App\Models\Good;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WarehouseReportByItemType
{
    public function getData($request)
    {
        $warehouseId = $request->get('warehouse_id');
        $timeRange = $request->get('time_range');

        $query = WWeighingSlip::with([
            'good',
            'warehouse'
        ]);

        // Filter by warehouse
        if ($warehouseId) {
            $query->where('warehouse_id', $warehouseId);
        }

        // Filter by time range
        if ($timeRange && is_array($timeRange) && count($timeRange) === 2) {
            // Xử lý nhiều format khác nhau
            $startDate = $timeRange[0];
            $endDate = $timeRange[1];

            // Nếu chỉ có ngày (10 ký tự), thêm thời gian
            if (strlen($startDate) === 10) {
                $startDate = $startDate . ' 00:00:00';
            } elseif (strlen($startDate) === 16) { // Format YYYY-MM-DD HH:MM
                $startDate = $startDate . ':00';
            }

            if (strlen($endDate) === 10) {
                $endDate = $endDate . ' 23:59:59';
            } elseif (strlen($endDate) === 16) { // Format YYYY-MM-DD HH:MM
                $endDate = $endDate . ':59';
            }

            $query->whereBetween('weighing_date', [$startDate, $endDate]);
        }

        // Get data grouped by good type
        $data = $query->get()
            ->groupBy(function ($item) {
                return $item->good->name ?? 'Unknown';
            })
            ->map(function ($group) {
                $importWeight = $group->where('good_direction', '1')->sum('netweight');
                $exportWeight = $group->where('good_direction', '2')->sum('netweight');

                return [
                    'good_name' => $group->first()->good->name ?? 'Unknown',
                    'import_weight' => $importWeight,
                    'export_weight' => $exportWeight,
                    'total_weight' => $importWeight + $exportWeight,
                ];
            })
            ->values();

        // Calculate grand total
        $grandTotal = [
            'import_weight' => $data->sum('import_weight'),
            'export_weight' => $data->sum('export_weight'),
            'total_weight' => $data->sum('total_weight'),
        ];

        // Prepare chart data
        $chartData = $data->map(function ($item) {
            return [
                'good_name' => $item['good_name'],
                'import_weight' => $item['import_weight'],
                'export_weight' => $item['export_weight'],
            ];
        })->toArray();

        return [
            'item_stats' => $data,
            'chart_data' => $chartData,
            'grand_total' => $grandTotal,
        ];
    }
}
