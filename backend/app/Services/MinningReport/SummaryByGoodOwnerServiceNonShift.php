<?php

namespace App\Services\MinningReport;

use App\Helpers\Enums\ReportTypeEnum;
use App\Models\Report;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SummaryByGoodOwnerServiceNonShift
{
    public function getData($scheduleId, $request = null)
    {
        $finalData = collect([]);

        $voyageBarges = VoyageBarge::with(['details.goodOwner', 'barge', 'locationTo', 'transportScheduleDetail', 'details.good'])
            ->where('transport_schedule_id', $scheduleId)
            ->get();

        $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])->find($scheduleId);
        $vesselName = $transportSchedule->vesselVoyage->vessel->name;

        $colSpanConfigIsGoodTitle = [
            'col_span_no' => 7,
            'col_span_receiver' => 0,
            'col_span_destination_port' => 0,
            'col_span_waterline_estimate_quantity' => 0,
            'col_span_number_of_shipment' => 0,
            'col_span_quantity' => 0,
            'col_span_remaining' => 0,
        ];

        $colSpanConfigIsSubtitle = [
            'col_span_no' => 3,
            'col_span_receiver' => 0,
            'col_span_destination_port' => 0,
            'col_span_waterline_estimate_quantity' => 1,
            'col_span_number_of_shipment' => 1,
            'col_span_quantity' => 1,
            'col_span_remaining' => 1,
        ];

        $colSpanConfigNormal = [
            'col_span_no' => 1,
            'col_span_receiver' => 1,
            'col_span_destination_port' => 1,
            'col_span_waterline_estimate_quantity' => 1,
            'col_span_number_of_shipment' => 1,
            'col_span_quantity' => 1,
            'col_span_remaining' => 1,
        ];

        $dataByGoodOwner = [];

        foreach ($voyageBarges as $voyageBarge) {

            foreach ($voyageBarge->details as $detail) {
                $waterlineDeliveryEstimateQuantity = $this->getWaterlineEstimateQuantity($scheduleId, $detail->good_id, $detail->owner_good_id, $voyageBarge->locationTo->id);

                $goodId = $detail->good_id;
                $ownerGoodId = $detail->goodOwner->id;
                $regQty = $voyageBarges
                    ->where('location_to', $voyageBarge->locationTo->id)
                    ->pluck('details')
                    ->flatten()
                    ->where('good_id', $goodId)
                    ->where('owner_good_id', $ownerGoodId)
                    ->sum('reg_quantity');

                $totalReceiveQuantity = 0;

                $voyageBarges->map(function ($voyageBarge) use ($goodId, $ownerGoodId, &$totalReceiveQuantity) {
                    $totalReceiveQuantity += $voyageBarge->details()->where('good_id', $goodId)->where('owner_good_id', $ownerGoodId)->sum('receive_quantity');
                });

                if (!isset($dataByGoodOwner[$goodId])) {
                    $dataByGoodOwner[$goodId] = [];
                }

                $key = $ownerGoodId . '-' . $voyageBarge->locationTo->id;

                if (!isset($dataByGoodOwner[$goodId][$key])) {
                    $dataByGoodOwner[$goodId][$key] = [
                        'receiver' => $detail->goodOwner->company_name,
                        'destination_port' => $voyageBarge->locationTo->name,
                        'waterline_estimate_quantity' => round($waterlineDeliveryEstimateQuantity, precision: 3),
                        'number_of_shipment' => 0,
                        'reg_quantity' => $regQty,
                        'quantity' => round($totalReceiveQuantity, 3),
                        'remaining' => 'Finish/Kết thúc',
                        'children' => [],
                        'good_id' => $detail->good_id,
                        'good_name' => $detail->good->name,
                        'owner_good_id' => $ownerGoodId,
                        'bg_color' => '#fff',
                        ...$colSpanConfigNormal,
                    ];
                }
            }
        }

        $counter = 1;

        foreach ($dataByGoodOwner as $goodId => $goodOwnerData) {
            $goodName = $goodOwnerData[array_key_first($goodOwnerData)]['good_name'];

            $sumOfQuantity = 0;
            $sumWaterline = 0;
            $sumOfNumberOfshipment = 0;
            $sumOfRegQuantity = 0;

            $finalData->push([
                'bg_color' => '#ffd966',
                'no' => $goodName,
                'is_good_title' => true,
                ...$colSpanConfigIsGoodTitle,
            ]);

            $shouldPushSubtotal = false;

            foreach ($goodOwnerData as $ownerGoodId => $item) {
                // $item['quantity'] = round(collect($item['children'])->sum('quantity'), 2);
                $remainingQuantity = $item['waterline_estimate_quantity'] - $item['quantity'];

                $item['no'] = $counter++;

                if ($remainingQuantity > 0) {
                    $item['remaining'] = round($remainingQuantity, 2);
                }

                $finalData->push($item);

                // dd($item);

                $sumWaterline += $item['waterline_estimate_quantity'];
                $sumOfQuantity += $item['quantity'];
                $sumOfRegQuantity += $item['reg_quantity'];

                $shouldPushSubtotal = true;
            }

            if ($shouldPushSubtotal) {
                $remainingSubtotal = $sumWaterline - $sumOfQuantity;

                $finalData->push([
                    'bg_color' => '#dbdbdb',
                    'no' => 'Subtotal',
                    'is_subtotal' => true,
                    'reg_quantity' => round($sumOfRegQuantity, 3),
                    'number_of_shipment' => round($sumOfNumberOfshipment, 3),
                    'quantity' => round($sumOfQuantity, 3),
                    'waterline_estimate_quantity' => round($sumWaterline, 3),
                    'remaining' => round($remainingSubtotal, 3),
                    ...$colSpanConfigIsSubtitle,
                ]);
            }
        }

        $allSubtotal = $finalData->where('is_subtotal');

        $finalData->push([
            'no' => 'Total',
            'bg_color' => '#ADD8E6',
            'is_subtotal' => true,
            'reg_quantity' => round($allSubtotal->sum('reg_quantity'), 3),
            'number_of_shipment' => $allSubtotal->sum('number_of_shipment'),
            'quantity' => round($allSubtotal->sum('quantity'), 3),
            'waterline_estimate_quantity' => round($allSubtotal->sum('waterline_estimate_quantity'), 3),
            'remaining' => round($allSubtotal->sum('remaining'), 3),
            ...$colSpanConfigIsSubtitle,
        ]);

        return [
            'tableDataBody' => $finalData,
            'tableDataHeader' => [
                'reportAt' => date('Y-m-d H:i:s'),
                'vesselName' => $vesselName,
            ],
            'filterOptions' => http_build_query([
                'transport_schedule_id' => $scheduleId,
            ]),
        ];
    }

    private function getWaterlineEstimateQuantity($scheduleId, $goodId, $ownerGoodId, $locationToId)
    {
        $waterlineEstimateQuantity = 0;

        $allVoyageBarge = VoyageBarge::where('transport_schedule_id', $scheduleId)
            ->where('location_to', $locationToId)
            ->whereHas('details', function ($query) use ($goodId, $ownerGoodId) {
                $query->where('good_id', $goodId);
            })
            ->get();

        foreach ($allVoyageBarge as $voyageBarge) {
            $regQuantity = $voyageBarge->details()->where('good_id', $goodId)->where('owner_good_id', $ownerGoodId)->sum('reg_quantity');
            $totalReg = $voyageBarge->details()->where('good_id', $goodId)->sum('reg_quantity');

            $totalDeliveryQuantity = $voyageBarge->transportScheduleDetail()->where('good_id', $goodId)->sum('loaded');

            $waterlineDeliveryEstimateQuantity = $totalDeliveryQuantity > 0
            ? round(($regQuantity / $totalReg) * $totalDeliveryQuantity, 2)
            : 0;

            $waterlineEstimateQuantity += $waterlineDeliveryEstimateQuantity;
        }

        return $waterlineEstimateQuantity;
    }

    public function createReport($transportScheduleId)
    {
        try {
            $uid = Str::uuid()->toString();
            $dateReport = Carbon::now();
            TransportSchedule::findOrFail($transportScheduleId);
            $reportData = $this->getData($transportScheduleId, );

            $reportTableContent = Blade::render('email.report.summary-by-customer', ['reportData' => $reportData]);

            $report = new Report();
            $report->uid = $uid;
            $report->transport_schedule_id = $transportScheduleId;
            $report->report_date = $dateReport;
            $report->report_type = ReportTypeEnum::SUMMARY_BY_GOOD_OWNER;
            $report->report_data = $reportTableContent;
            $report->save();

            return $report;
        } catch (\Exception $e) {
            Log::error('Error creating report: ' . $e->getMessage());
            throw $e;
        }
    }
}
