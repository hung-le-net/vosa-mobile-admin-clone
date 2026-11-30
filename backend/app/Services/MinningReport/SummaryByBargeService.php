<?php

namespace App\Services\MinningReport;

use App\Helpers\Enums\ReportTypeEnum;
use App\Models\Report;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SummaryByBargeService
{
    public function getData($scheduleId, $request = null)
    {
        $finalData = collect([]);

        $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])
            ->where('uid', $scheduleId)
            ->first();

        if ($transportSchedule == null) {
            $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])
                ->where('id', $scheduleId)
                ->first();
        }

        $scheduleId = $transportSchedule->id;

        $voyageBarges = VoyageBarge::with(['details.goodOwner', 'barge', 'locationTo', 'transportScheduleDetail', 'details.good'])
            ->where('transport_schedule_id', $transportSchedule->id)
            ->get();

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

        $shifts = collect([
            [
                'type' => 'day',
                'from' => '06:00:00',
                'to' => '17:59:59',
                'display_from' => '06:00',
                'display_to' => '18:00',
            ],
            [
                'type' => 'night',
                'from' => '18:00:00',
                'to' => '05:59:59',
                'display_from' => '18:00',
                'display_to' => '06:00',
            ],
        ]);

        $dataByGoodOwner = [];

        foreach ($voyageBarges as $voyageBarge) {
            foreach ($voyageBarge->details as $detail) {
                $waterlineDeliveryEstimateQuantity = $this->getWaterlineEstimateQuantityByGoodIdOnBarge(
                    $detail->good_id,
                    $voyageBarge->barge_id,
                    $scheduleId,
                    $voyageBarge->location_to
                );

                $goodId = $detail->good_id;
                $bargeId = $voyageBarge->barge_id;
                $ownerGoodId = $detail->goodOwner->id;
                $locationTo = $voyageBarge->location_to;

                $totalReceiveQuantity = $voyageBarge->details()
                    ->whereHas('voyageBarge', function ($query) use ($locationTo) {
                        $query->where('location_to', $locationTo);
                    })
                    ->sum('receive_quantity');
                if (!isset($dataByGoodOwner[$goodId][$bargeId][$locationTo])) {
                    $dataByGoodOwner[$goodId][$bargeId][$locationTo] = [
                        'receiver' => $voyageBarge->barge->name,
                        'destination_port' => $voyageBarge->locationTo->name,
                        'waterline_estimate_quantity' => round($waterlineDeliveryEstimateQuantity, 3),
                        'number_of_shipment' => 0,
                        'quantity' => round($totalReceiveQuantity, 3),
                        'remaining' => 'Finish/Kết thúc',
                        'children' => [],
                        'good_id' => $detail->good_id,
                        'good_name' => $detail->good->name,
                        'owner_good_id' => $ownerGoodId,
                        'bg_color' => '#a9d08e',
                        ...$colSpanConfigNormal,
                    ];

                    $weighingSlips = WeighingSlip::whereIn('voyage_barge_id', $voyageBarges->pluck('id'))
                        ->get();

                    $weighingDates = $weighingSlips->pluck('weighing_date')
                        ->map(fn($date) => Carbon::parse($date)->format('d-m-Y'))
                        ->unique()
                        ->values();

                    $weighingDates = $weighingDates->sort();

                    if ($weighingDates->isNotEmpty()) {
                        $firstDate = Carbon::createFromFormat('d-m-Y', $weighingDates->first())->subDay()->format('d-m-Y');
                        $lastDate = Carbon::createFromFormat('d-m-Y', $weighingDates->last())->addDay()->format('d-m-Y');

                        $weighingDates = collect([$firstDate])
                            ->merge($weighingDates)
                            ->push($lastDate)
                            ->unique()
                            ->sort()
                            ->values();
                    }

                    $weighingDates = $weighingDates->sort(function ($a, $b) {
                        return Carbon::createFromFormat('d-m-Y', $a)->lt(Carbon::createFromFormat('d-m-Y', $b)) ? -1 : 1;
                    });

                    $intervals = $weighingDates->flatMap(function ($date) use ($shifts) {
                        return $shifts->map(function ($shift) use ($date) {
                            $start = Carbon::parse($date . ' ' . $shift['from']);
                            $end = Carbon::parse($date . ' ' . $shift['to']);

                            if ($end->lessThan($start)) {
                                $end->addDay();
                            }

                            return [
                                'shift_type' => $shift['type'],
                                'date' => $date,
                                'start' => $start->format('d-m-Y H:i:s'),
                                'end' => $end->format('d-m-Y H:i:s'),
                                'start_time' => $start->format('H:i'),
                                'end_time' => $end->format('H:i'),
                                'display_from' => $shift['display_from'],
                                'display_to' => $shift['display_to'],
                            ];
                        });
                    });

                    $remainingQuantity = $waterlineDeliveryEstimateQuantity;

                    $children = $intervals->map(function ($interval) use ($voyageBarges, $goodId, $transportSchedule, $voyageBarge, &$remainingQuantity, $colSpanConfigNormal, $scheduleId) {
                        $intervalStart = Carbon::parse($interval['start']);
                        $intervalEnd = Carbon::parse($interval['end']);

                        $weighingSlips = WeighingSlip::whereIn('voyage_barge_id', $voyageBarges->where('barge_id', $voyageBarge->barge_id)->where('location_to', $voyageBarge->location_to)->pluck('id'))
                            ->where('good_id', $goodId)
                            ->whereBetween('date_out', [$intervalStart, $intervalEnd])
                            ->get();

                        $netWeight = $weighingSlips->sum('netweight') / 1000;

                        $remaining = $remainingQuantity - $netWeight;

                        if (abs($remaining) < 0.0001) {
                            $remaining = 0;
                        }

                        $remainingQuantity = $remaining;

                        return [
                            'receiver' => $interval['date'],
                            'destination_port' => "({$interval['display_from']}-{$interval['display_to']})",
                            'waterline_estimate_quantity' => round($remainingQuantity + $netWeight, 3),
                            'number_of_shipment' => $weighingSlips->count(),
                            'quantity' => round($netWeight, 3),
                            'remaining' => round($remaining, 3),
                            'allow_redirect' => true,
                            'filterOptions' => http_build_query([
                                'transport_schedule_uid' => $transportSchedule->uid,
                                'voyage_barge_id' => $voyageBarge->id,
                                'time_range' => json_encode([$intervalStart->format('Y-m-d H:i:s'), $intervalEnd->format('Y-m-d H:i:s')]),
                                'good_id' => $goodId,
                                'location_to' => $voyageBarge->locationTo->id,
                            ]),
                            'row_span_waterline_estimate_quantity' => 0,
                            ...$colSpanConfigNormal,
                        ];
                    })->filter(fn($child) => $child['number_of_shipment'] > 0)->values();

                    if ($children->count() > 0) {
                        $firstChild = $children->first();
                        $firstChild['row_span_waterline_estimate_quantity'] = $children->count();
                        $children = $children->map(fn($child, $index) => $index === 0 ? $firstChild : $child);

                        $dataByGoodOwner[$goodId][$bargeId][$locationTo]['children'] = collect($dataByGoodOwner[$goodId][$bargeId][$locationTo]['children'])
                            ->merge($children)
                            ->values();
                        $dataByGoodOwner[$goodId][$bargeId][$locationTo]['number_of_shipment'] += $children->sum('number_of_shipment');
                        $dataByGoodOwner[$goodId][$bargeId][$locationTo]['quantity'] = round($dataByGoodOwner[$goodId][$bargeId][$locationTo]['quantity'] + $children->sum('quantity'), 3);
                    }
                }
            }
        }

        $counter = 1;

        foreach ($dataByGoodOwner as $goodId => $goodOwnerData) {
            // Lấy good_name từ phần tử đầu tiên của cấu trúc mới
            $firstBarge = array_key_first($goodOwnerData);
            $firstLocation = array_key_first($goodOwnerData[$firstBarge]);
            $goodName = $goodOwnerData[$firstBarge][$firstLocation]['good_name'];

            $sumOfQuantity = 0;
            $sumWaterline = 0;
            $sumOfNumberOfshipment = 0;

            // Kiểm tra xem có item nào có number_of_shipment > 0 không
            $hasShipment = false;
            foreach ($goodOwnerData as $bargeData) {
                foreach ($bargeData as $locationData) {
                    if ($locationData['number_of_shipment'] > 0) {
                        $hasShipment = true;
                        break 2;
                    }
                }
            }

            if ($hasShipment) {
                $finalData->push([
                    'bg_color' => '#ffd966',
                    'no' => $goodName,
                    'is_good_title' => true,
                    ...$colSpanConfigIsGoodTitle,
                ]);
            }

            $shouldPushSubtotal = false;

            foreach ($goodOwnerData as $bargeData) {
                foreach ($bargeData as $item) {
                    if ($item['number_of_shipment'] > 0) {
                        $item['quantity'] = round(collect($item['children'])->sum('quantity'), 3);
                        $remainingQuantity = round($item['waterline_estimate_quantity'] - $item['quantity'], 3);
                        $item['no'] = $counter++;

                        if ($remainingQuantity > 0) {
                            $item['remaining'] = round($remainingQuantity, 3);
                        }

                        $finalData->push($item);

                        $sumWaterline += round($item['waterline_estimate_quantity'], 3);
                        $sumOfQuantity += round($item['quantity'], 3);
                        $sumOfNumberOfshipment += round($item['number_of_shipment'], 3);
                        $shouldPushSubtotal = true;
                    }
                }
            }

            if ($shouldPushSubtotal) {
                $remainingSubtotal = $sumWaterline - $sumOfQuantity;

                $finalData->push([
                    'bg_color' => '#dbdbdb',
                    'no' => 'Subtotal',
                    'is_subtotal' => true,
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
            'number_of_shipment' => round($allSubtotal->sum('number_of_shipment'), 3),
            'quantity' => round($allSubtotal->sum('quantity'), 3),
            'waterline_estimate_quantity' => round($allSubtotal->sum('waterline_estimate_quantity'), 3),
            'remaining' => round($allSubtotal->sum('remaining'), 3),
            ...$colSpanConfigIsSubtitle,
        ]);

        return [
            'tableDataBody' => $finalData,
            'tableDataHeader' => [
                'reportAt' => date('Y-m-d H:i:s'),
                'transportScheduleName' => $transportSchedule->name,
                'vesselName' => $vesselName,
            ],
            'filterOptions' => http_build_query([
                'transport_schedule_uid' => $transportSchedule->uid,
            ]),
        ];
    }

    private function getWaterlineEstimateQuantityByGoodIdOnBarge($goodId, $bargeId, $scheduleId, $locationTo)
    {
        $waterlineEstimateQuantity = 0;
        $allVoyageBarge = VoyageBarge::with('transportScheduleDetail')->where('transport_schedule_id', $scheduleId)
            ->where('barge_id', $bargeId)
            ->where('location_to', $locationTo)
            ->whereHas('transportScheduleDetail', function ($query) use ($goodId, $bargeId) {
                $query->where('good_id', $goodId);
            })
            ->get();

        foreach ($allVoyageBarge as $voyageBarge) {
            foreach ($voyageBarge->transportScheduleDetail as $detail) {
                if ($detail->good_id == $goodId) {
                    $waterlineEstimateQuantity += $detail->loaded;
                }
            }
        }

        return $waterlineEstimateQuantity;
    }

    public function createReport($transportScheduleId)
    {
        try {
            $uid = Str::uuid()->toString();
            $dateReport = Carbon::now();
            TransportSchedule::findOrFail($transportScheduleId);
            $reportData = $this->getData($transportScheduleId,);

            // return view('email.report.summary-by-barge-and-shift', ['reportData' => $reportData]);

            $reportTableContent = Blade::render('email.report.summary-by-barge-and-shift', ['reportData' => $reportData]);

            $report = new Report();
            $report->uid = $uid;
            $report->transport_schedule_id = $transportScheduleId;
            $report->report_date = $dateReport;
            $report->report_type = ReportTypeEnum::SUMMARY_BY_GOOD_OWNER_AND_SHIFT;
            $report->report_data = $reportTableContent;
            $report->save();

            return $report;
        } catch (\Exception $e) {
            Log::error('Error creating report: ' . $e->getMessage());
            throw $e;
        }
    }
}
