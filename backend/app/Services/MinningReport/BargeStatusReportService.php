<?php

namespace App\Services\MinningReport;

use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use Illuminate\Support\Carbon;

class BargeStatusReportService
{
    public function getData($transportScheduleId, $request)
    {
        $reportData = collect([]);

        $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])
            ->where('uid', $transportScheduleId)
            ->first();

        if ($transportSchedule == null) {
            $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])
                ->where('id', $transportScheduleId)
                ->first();
        }

        $voyageBarges = VoyageBarge::with(['details.good', 'details.goodOwner', 'barge', 'locationTo', 'transportScheduleDetail', 'barge.status'])
            ->where('transport_schedule_id', $transportSchedule->id)
            ->get();

        $goodGroups = [];

        foreach ($voyageBarges as $voyageBarge) {
            $bargeName = optional($voyageBarge->barge)->name;
            $portTarget = optional($voyageBarge->locationTo)->name;

            foreach ($voyageBarge->details as $detail) {

                $goodOwnerId = optional($detail->goodOwner)->id;
                $goodId = $detail->good_id;
                $totalDeliveryQuantity = $voyageBarge->transportScheduleDetail()->where('good_id', $goodId)->sum('loaded');
                $totalRegQuantity = $voyageBarge->details()->where('good_id', $goodId)->sum('reg_quantity');

                $receiveQuantity = round($detail->receive_quantity, 3);
                $regQuantity = $voyageBarge->details()->where('good_id', $goodId)->where('owner_good_id', $goodOwnerId)->sum('reg_quantity');

                $waterlineDeliveryEstimateQuantity = ($totalRegQuantity > 0)
                    ? round(($regQuantity / $totalRegQuantity) * $totalDeliveryQuantity, 3)
                    : 0;

                $remainingQuantity = round($waterlineDeliveryEstimateQuantity - $receiveQuantity, 3);

                $key = "{$goodId}-{$portTarget}-{$goodOwnerId}-{$voyageBarge->barge_id}";

                $percent = ($totalRegQuantity > 0) ? ($regQuantity / $totalRegQuantity) * $totalDeliveryQuantity : 0;

                $goodGroups[$key] = [
                    'voyage_barge_id' => $voyageBarge->id,
                    'barge_id' => $voyageBarge->barge_id,
                    'barge_name' => $bargeName,
                    'barge_status_color' => $voyageBarge->barge_status?->color,
                    'voyage_barge_status' => $voyageBarge->barge_status?->name,
                    'port_target' => $portTarget,
                    'location_to_id' => $voyageBarge->location_to,
                    'owner_good_id' => $goodOwnerId,
                    'good_name' => optional($detail->good)->name,
                    'good_owner' => optional($detail->goodOwner)->company_name,
                    'good_id' => $goodId,
                    'reg_quantity' => round($regQuantity, 3),
                    'receive_quantity' => round($receiveQuantity, 3),
                    'waterline_delivery_estimate_quantity' => round($waterlineDeliveryEstimateQuantity, 3),
                    'remaining_quantity' => round($remainingQuantity, 3),
                    'extract' => true,
                    'is_subtotal' => false,
                    'loaded' => $totalDeliveryQuantity,
                    'total_reg' => $totalRegQuantity,
                    'regQuantity' => $regQuantity,
                    'percent' => $percent,
                    'detail_id' => $detail->id,
                ];
            }
        }

        $reportData = collect(array_values($goodGroups));

        $groupedDataByGood = $reportData->groupBy('good_id');
        $finalData = collect([]);

        foreach ($groupedDataByGood as $goodId => $goodGroup) {
            $portGroups = $goodGroup->groupBy('port_target');

            foreach ($portGroups as $portTarget => $portGroup) {
                $portCount = $portGroup->count();
                $isFirstForPort = true;

                $bargeGroups = $portGroup->groupBy('barge_id');

                foreach ($bargeGroups as $bargeId => $bargeGroup) {
                    $bargeCount = $bargeGroup->count();
                    $isFirstForBarge = true;

                    foreach ($bargeGroup as $item) {
                        if ($isFirstForPort) {
                            $item['row_span_port_target'] = $portCount;
                            $isFirstForPort = false;
                        } else {
                            $item['row_span_port_target'] = 0;
                        }

                        if ($isFirstForBarge) {
                            $item['row_span_barge_id'] = $bargeCount;
                            $isFirstForBarge = false;
                        } else {
                            $item['row_span_barge_id'] = 0;
                        }

                        $finalData->push($item);
                    }
                }
            }
        }

        $result = collect([]);
        foreach ($finalData->groupBy('good_id') as $goodId => $goodGroup) {
            $summaryObject = [
                'barge_id' => null,
                'barge_name' => null,
                'voyage_barge_status' => null,
                'port_target' => null,
                'col_span' => 9,
                'row_span_port_target' => 0,
                'row_span_barge_id' => 0,
                'no' => $goodGroup->first()['good_name'] ?? 'Unknown',
                'extract' => false,
                'is_subtotal' => false,
            ];

            $result->push($summaryObject);

            foreach ($goodGroup->sortBy('port_target') as $item) {
                $result->push($item);
            }

            $subtotal = [
                'no' => 'SUB TOTAL/ TỔNG THEO LOẠI HÀNG:',
                'barge_id' => 1,
                'barge_name' => 'Subtotal',
                'voyage_barge_status' => 1,
                'port_target' => 1,
                'location_to_id' => 1,
                'owner_good_id' => 1,
                'good_name' => 1,
                'good_owner' => null,
                'good_id' => $goodId,
                'reg_quantity' => round($goodGroup->sum('reg_quantity'), 3),
                'receive_quantity' => round($goodGroup->sum('receive_quantity'), 3),
                'waterline_delivery_estimate_quantity' => round($goodGroup->sum('waterline_delivery_estimate_quantity'), 3),
                'remaining_quantity' => round($goodGroup->sum('remaining_quantity'), 3),
                'extract' => true,
                'is_subtotal' => true,
                'col_span' => 5,
                'row_span_port_target' => 0,
                'row_span_barge_id' => 0,
                'isSubtotal' => true,
            ];

            $result->push($subtotal);
        }

        $summary = [
            'no' => 'SUMMARY/ TỔNG SỐ:',
            'barge_id' => null,
            'barge_name' => null,
            'voyage_barge_status' => null,
            'port_target' => null,
            'location_to_id' => null,
            'owner_good_id' => null,
            'good_name' => null,
            'good_owner' => null,
            'good_id' => null,
            'reg_quantity' => round($finalData->sum('reg_quantity'), 3),
            'receive_quantity' => round($finalData->sum('receive_quantity'), 3),
            'waterline_delivery_estimate_quantity' => round($finalData->sum('waterline_delivery_estimate_quantity'), 3),
            'remaining_quantity' => round($finalData->sum('remaining_quantity'), 3),
            'extract' => true,
            'is_subtotal' => true,
            'col_span' => 5,
            'row_span_port_target' => 0,
            'row_span_barge_id' => 0,
        ];

        $result->push($summary);

        //added no
        $counter = 1;

        $result = $result->map(function ($item) use (&$counter) {
            if ($item['extract'] == true && $item['is_subtotal'] == false) {
                if (!$item['row_span_barge_id'] == 0) {
                    $item['no'] = $counter;
                    $counter++;
                } else {
                    $item['no'] = $counter - 1;
                }
            }
            return $item;
        });

        return [
            'tableDataBody' => $result->values(),
            'tableDataHeader' => [
                'transportScheduleName' => $transportSchedule->name,
                'reportAt' => Carbon::now()->format('d/m/Y H:i:s'),
            ],
            'filterOptions' => http_build_query([
                'transport_schedule_uid' => $transportSchedule->uid,
            ]),
        ];
    }
}
