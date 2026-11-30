<?php

namespace App\Services\WarehouseReport;

use App\Models\WWeighingSlip;
use App\Models\WVesselVoyage;
use Illuminate\Support\Carbon;

class WTransportTruckReportService
{
    public function getData($request)
    {
        # handle filter
        $timeRange = $request->get('time_range');
        if (is_string($timeRange)) {
            $timeRange = json_decode($timeRange, true);
        }
        $start = $timeRange ? Carbon::parse($timeRange[0])->format('Y-m-d H:i:s') : null;
        $end = $timeRange ? Carbon::parse($timeRange[1])->format('Y-m-d H:i:s') : null;

        $wVesselVoyageId = $request->get('w_vessel_voyage_id');
        $carPlate = $request->get('car_plate');

        $wVesselVoyage = WVesselVoyage::find($wVesselVoyageId);
        $wWeighingSlipsQuery = WWeighingSlip::query();
        $wWeighingSlipsQuery = WWeighingSlip::where('w_vessel_voyage_id', $wVesselVoyageId)
            ->when($start, fn($query) => $query->where('weighing_date', '>=', $start))
            ->when($end, fn($query) => $query->where('weighing_date', '<=', $end))
            ->selectRaw('*, TIMESTAMPDIFF(MINUTE, date_in, date_out) AS production_time');

        if ($carPlate) {
            $wWeighingSlipsQuery->where('car_plate', $carPlate);
        }
        $wWeighingSlipByCarPlates = $wWeighingSlipsQuery->get()->groupBy('car_plate');
        $counter = 1;
        $reportData = collect([]);
        foreach ($wWeighingSlipByCarPlates as $carPlate => $wWeighingSlips) {
            foreach ($wWeighingSlips as $wWeighingSlip) {
                $wWeighingSlip->weight_diff =  $wWeighingSlip->netweight - $wWeighingSlip->delivered;
            }
            $data = [
                'car_plate' => $carPlate,
                'total_pciked_up_count' => count($wWeighingSlips),
                'total_picked_up_quantity_warehouse' => $wWeighingSlips->sum('netweight'),
                'total_picked_up_quantity_port' => $wWeighingSlips->sum(callback: 'delivered'),
                'total_weight_diff' => $wWeighingSlips->sum('netweight') - $wWeighingSlips->sum(callback: 'delivered'),
                'max_weight_diff' => $wWeighingSlips->max('weight_diff'),
                'min_weight_diff' => $wWeighingSlips->min('weight_diff'),
                'average_time' =>  (int) $wWeighingSlips->avg('production_time'),
                'shortest_time' => $wWeighingSlips->min('production_time'),
                'longest_time' => $wWeighingSlips->max('production_time'),
            ];
            $reportData->push($data);
            $counter++;
        }

        $subtotal = [
            'car_plate' => 'TỔNG CỘNG',
            'is_subtotal' => true,
            'total_pciked_up_count' => round($reportData->sum('total_pciked_up_count'), 2),
            'total_picked_up_quantity_warehouse' => round($reportData->sum('total_picked_up_quantity_warehouse'), 2),
            'total_picked_up_quantity_port' => round($reportData->sum('total_picked_up_quantity_port'), 2),
            'total_weight_diff' => round($reportData->sum('total_weight_diff'), 2),
        ];

        $reportData->push($subtotal);

        $filterOptions = [
            'w_vessel_voyage_id' => $wVesselVoyageId
        ];

        if ($timeRange !== null) {
            $filterOptions['time_range'] = json_encode($timeRange);
        }

        $filterQueryString = http_build_query($filterOptions);

        return [
            'tableDataBody' => $reportData,
            'tableDataHeader' => [
                'wTransportOrderCode' => '',
                'timeReport' => date('H:i \\n\\gà\\y d/m/Y'),
                'timeFilterStart' => $start ? Carbon::parse($start)->format('d/m/Y H:i') : null,
                'timeFilterEnd' => $end ? Carbon::parse($end)->format('d/m/Y H:i') : null,
                'customerName' => '',
                'voyageNo' => $wVesselVoyage->voyage_no,
                'goodName' => '',
                'locationToName' => '',
                'report_template_no' => 'BC-VOSA-08',
            ],
            'filterOptions' => $filterQueryString,
        ];
    }
}
