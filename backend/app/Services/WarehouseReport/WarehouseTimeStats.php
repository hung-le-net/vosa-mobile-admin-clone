<?php

namespace App\Services\WarehouseReport;

use App\Models\Partner;
use App\Models\Warehouse;
use App\Models\WWeighingSlip;
use Illuminate\Support\Facades\Log;

class WarehouseTimeStats
{
    public function getData($request)
    {
        $timeRange = $request->get('time_range');
        $warehouseIdFromRequest = $request->get('warehouse_id');
        $groupBy = $request->get('group_by', 'month'); // month, week, day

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

        // Query dữ liệu
        $query = WWeighingSlip::with(['good', 'partner', 'warehouse'])
            ->when($warehouseIdFromRequest, function ($query) use ($warehouseIdFromRequest) {
                $query->where('warehouse_id', $warehouseIdFromRequest);
            })
            ->whereHas('partner')
            ->where(function ($query) use ($start, $end) {
                $query->where(function ($subQuery) use ($start, $end) {
                    $subQuery->where('good_direction', 1)
                        ->whereBetween('weighing_date', [$start, $end]);
                })->orWhere(function ($subQuery) use ($start, $end) {
                    $subQuery->where('good_direction', 2)
                        ->whereBetween('weighing_date', [$start, $end]);
                });
            })
            ->orderBy('weighing_date');

        $weighingSlips = $query->get();

        // Group theo thời gian
        $timeStats = [];
        $grandTotal = [
            'import_total' => 0,
            'export_total' => 0,
            'total' => 0
        ];

        // Tạo tất cả các khoảng thời gian trong range để đảm bảo không thiếu
        if ($groupBy === 'month') {
            $current = $start->copy()->startOfMonth();
            $endMonth = $end->copy()->startOfMonth();

            while ($current <= $endMonth) {
                $dateKey = $current->format('Y-m');
                $timeStats[$dateKey] = [
                    'date' => $current->format('m/Y'),
                    'import_total' => 0,
                    'export_total' => 0,
                    'total' => 0
                ];
                $current->addMonth();
            }
        } elseif ($groupBy === 'quarter') {
            $current = $start->copy()->startOfQuarter();
            $endQuarter = $end->copy()->startOfQuarter();

            while ($current <= $endQuarter) {
                $quarter = ceil($current->month / 3);
                $dateKey = $current->format('Y') . '-Q' . $quarter;
                $timeStats[$dateKey] = [
                    'date' => "Quý {$quarter} (" . $current->format('Y') . ")",
                    'import_total' => 0,
                    'export_total' => 0,
                    'total' => 0
                ];
                $current->addQuarter();
            }
        }

        foreach ($weighingSlips as $slip) {
            $dateKey = $this->getDateKey($slip->weighing_date, $groupBy);

            if (!isset($timeStats[$dateKey])) {
                $timeStats[$dateKey] = [
                    'date' => $this->formatDateKey($dateKey, $groupBy),
                    'import_total' => 0,
                    'export_total' => 0,
                    'total' => 0
                ];
            }

            $weight = $slip->netweight ?? 0;

            if ($slip->good_direction == 1) { // Import
                $timeStats[$dateKey]['import_total'] += $weight;
                $grandTotal['import_total'] += $weight;
            } elseif ($slip->good_direction == 2) { // Export
                $timeStats[$dateKey]['export_total'] += $weight;
                $grandTotal['export_total'] += $weight;
            }

            $timeStats[$dateKey]['total'] = $timeStats[$dateKey]['import_total'] + $timeStats[$dateKey]['export_total'];
            $grandTotal['total'] = $grandTotal['import_total'] + $grandTotal['export_total'];
        }

        // Sort by date
        ksort($timeStats);
        $timeStats = array_values($timeStats);

        // Prepare chart data
        $chartData = [];
        foreach ($timeStats as $stat) {
            $chartData[] = [
                'date' => $stat['date'],
                'import' => $stat['import_total'],
                'export' => $stat['export_total'],
                'total' => $stat['total']
            ];
        }

        return [
            'success' => true,
            'data' => [
                'time_stats' => $timeStats,
                'chart_data' => $chartData,
                'grand_total' => $grandTotal,
                'filter_info' => [
                    'warehouse_name' => $warehouse ? $warehouse->name : 'All Warehouses',
                    'start_date' => $start->format('Y-m-d H:i'),
                    'end_date' => $end->format('Y-m-d H:i'),
                    'warehouse_id' => $warehouseIdFromRequest,
                    'group_by' => $groupBy
                ]
            ]
        ];
    }

    private function getDateKey($date, $groupBy)
    {
        $carbon = \Carbon\Carbon::parse($date);

        switch ($groupBy) {
            case 'week':
                return $carbon->format('Y-W'); // Year-Week number
            case 'month':
                return $carbon->format('Y-m'); // Year-Month
            case 'quarter':
                $quarter = ceil($carbon->month / 3);
                return $carbon->format('Y') . '-Q' . $quarter; // Year-Quarter
            case 'year':
                return $carbon->format('Y'); // Year
            case 'day':
            default:
                return $carbon->format('Y-m-d'); // Year-Month-Day
        }
    }

    private function formatDateKey($dateKey, $groupBy)
    {
        switch ($groupBy) {
            case 'week':
                $parts = explode('-', $dateKey);
                $year = $parts[0];
                $week = $parts[1];
                return "Tuần {$week} ({$year})";
            case 'month':
                $carbon = \Carbon\Carbon::createFromFormat('Y-m', $dateKey);
                return $carbon->format('m/Y'); // MM/YYYY
            case 'quarter':
                $parts = explode('-Q', $dateKey);
                $year = $parts[0];
                $quarter = $parts[1];
                return "Quý {$quarter} ({$year})";
            case 'year':
                return $dateKey; // Just year
            case 'day':
            default:
                $carbon = \Carbon\Carbon::createFromFormat('Y-m-d', $dateKey);
                return $carbon->format('d/m/Y'); // DD/MM/YYYY
        }
    }
}
