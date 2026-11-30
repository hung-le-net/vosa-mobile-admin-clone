<?php

namespace App\Services\MinningReport;

use App\Models\Partner;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;
use Illuminate\Support\Carbon;

class SummaryByShiftService
{
    public function getData($scheduleId, $request)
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

        $colSpanConfigIsGoodTitle = [
            'col_span_no' => 6,
            'col_span_receiver' => 0,
            'col_span_destination_port' => 0,
            'col_span_waterline_estimate_quantity' => 0,
            'col_span_number_of_shipment' => 0,
            'col_span_quantity' => 0,
            'col_span_remaining' => 0,
        ];

        $colSpanConfigIsSubtitle = [
            'col_span_no' => 2,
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
                $customerId = $detail->goodOwner->id;

                $goodId = $detail->good_id;
                $bargeId = $voyageBarge->barge_id;
                $ownerGoodId = $detail->goodOwner->id;
                $waterlineDeliveryEstimateQuantity = $this->getWaterlineEstimateQuantityByGoodIdOnBarge(
                    $detail->good_id,
                    $voyageBarge->barge_id,
                    $scheduleId,
                    $voyageBarge->locationTo->id
                );

                $key = $voyageBarge->locationTo->id . '-' . $goodId;

                $totalReceiveQuantity = $voyageBarge->details()->sum('receive_quantity');

                $allVoyageBargesTargetPort = $voyageBarges->where('location_to', $voyageBarge->locationTo->id);
                $ownerGoodIdOfTargetPort = collect();

                $allVoyageBargesTargetPort->each(function ($voyageBarge) use (&$ownerGoodIdOfTargetPort) {
                    $voyageBarge->details->each(function ($detail) use (&$ownerGoodIdOfTargetPort) {
                        $ownerGoodIdOfTargetPort->push($detail->goodOwner->id);
                    });
                });

                $ownerGoodIdOfTargetPort = $ownerGoodIdOfTargetPort->unique()->values();

                if (!isset($dataByGoodOwner[$goodId][$key])) {
                    $dataByGoodOwner[$goodId][$key] = $dataByGoodOwner[$goodId][$key] ?? [
                        // 'receiver' => $voyageBarge->barge->name,
                        'destination_port' => $voyageBarge->locationFrom->name . ' - ' . $voyageBarge->locationTo->name,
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
                                'start' => $start->format('d-m-Y H:i'),
                                'end' => $end->format('d-m-Y H:i'),
                                'start_time' => $start->format('H:i'),
                                'end_time' => $end->format('H:i'),
                                'display_from' => $shift['display_from'],
                                'display_to' => $shift['display_to'],
                            ];
                        });
                    });

                    $remainingQuantity = $waterlineDeliveryEstimateQuantity;

                    $children = $intervals->map(function ($interval) use ($goodId, $voyageBarge, &$remainingQuantity, $colSpanConfigNormal, $scheduleId, $transportSchedule, $voyageBarges, $ownerGoodIdOfTargetPort) {
                        $intervalStart = Carbon::parse($interval['start']);
                        $intervalEnd = Carbon::parse($interval['end']);

                        $weighingSlipsByCustomer = WeighingSlip::whereIn('voyage_barge_id', $voyageBarges->where('location_to', $voyageBarge->locationTo->id)->pluck('id'))
                            ->where('good_id', $goodId)
                            ->whereIn('good_owner_id', $ownerGoodIdOfTargetPort)
                            ->whereBetween('date_out', [$intervalStart, $intervalEnd])
                            ->get()
                            ->groupBy(['good_owner_id']);

                        // Tiếp tục xử lý các $customerChildren như bình thường
                        $customerChildren = $weighingSlipsByCustomer->map(function ($slips, $customerId) use (&$remainingQuantity, $colSpanConfigNormal, $goodId, $voyageBarge, $transportSchedule, $intervalStart, $intervalEnd) {
                            // Tương tự như logic hiện tại
                            $customerName = Partner::find($customerId)->company_name;

                            $netWeight = $slips->sum('netweight') / 1000;
                            $remaining = round($remainingQuantity, 3) - round($netWeight, 3);

                            if (abs($remaining) < 0.0001) {
                                $remaining = 0;
                            }

                            $remainingQuantity = $remaining;

                            return [
                                'destination_port' => $customerName,
                                'number_of_shipment' => $slips->count(),
                                'quantity' => round($netWeight, 3),
                                'allow_redirect' => true,
                                'filterOptions' => http_build_query([
                                    'good_id' => $goodId,
                                    'customer_id' => $customerId,
                                    'transport_schedule_uid' => $transportSchedule->uid,
                                    'location_to' => $voyageBarge->locationTo->id,
                                    'time_range' => json_encode([$intervalStart->format('Y-m-d H:i:s'), $intervalEnd->format('Y-m-d H:i:s')]),
                                ]),
                                ...$colSpanConfigNormal,
                            ];
                        })->values();

                        return [
                            'bg_color' => '#edf7f0',
                            'destination_port' => "{$interval['date']} ({$interval['display_from']} - {$interval['display_to']})",
                            'number_of_shipment' => $weighingSlipsByCustomer->sum->count(),
                            'quantity' => round($customerChildren->sum('quantity'), 3),
                            'remaining' => round($remainingQuantity, 3),
                            'children' => $customerChildren,
                            'row_span_waterline_estimate_quantity' => 1,
                            ...$colSpanConfigNormal,
                        ];
                    })->filter(fn($child) => $child !== null && $child['number_of_shipment'] > 0)->values();

                    if ($children->count() > 0) {
                        $firstChild = $children->first();
                        // $firstChild['row_span_waterline_estimate_quantity'] = $children->count();
                        $children = $children->map(fn($child, $index) => $index === 0 ? $firstChild : $child);

                        $dataByGoodOwner[$goodId][$key]['children'] = collect($dataByGoodOwner[$goodId][$key]['children'])
                            ->merge($children)
                            ->values();
                        $dataByGoodOwner[$goodId][$key]['number_of_shipment'] += $children->sum('number_of_shipment');
                        $dataByGoodOwner[$goodId][$key]['quantity'] = round($dataByGoodOwner[$goodId][$key]['quantity'] + $children->sum('quantity'), 3);
                    }
                }
            }
        }

        $counter = 1;

        foreach ($dataByGoodOwner as $goodId => $goodOwnerData) {
            $goodName = $goodOwnerData[array_key_first($goodOwnerData)]['good_name'];

            $sumOfQuantity = 0;
            $sumWaterline = 0;
            $sumOfNumberOfshipment = 0;

            $shouldPushHeader = collect($goodOwnerData)->contains(fn($item) => $item['number_of_shipment'] > 0);

            if ($shouldPushHeader) {
                $finalData->push([
                    'bg_color' => '#ffd966',
                    'no' => $goodName,
                    'is_good_title' => true,
                    ...$colSpanConfigIsGoodTitle,
                ]);
            }

            $shouldPushSubtotal = false;

            foreach ($goodOwnerData as $item) {
                if ($item['number_of_shipment'] > 0) {
                    $item['quantity'] = round(collect($item['children'])->sum('quantity'), 3);
                    $remainingQuantity = round($item['waterline_estimate_quantity'] - $item['quantity'], 3);
                    $item['no'] = $counter++;

                    if ($remainingQuantity > 0) {
                        $item['remaining'] = round($remainingQuantity, 3);
                    }

                    $finalData->push($item);

                    $sumWaterline += $item['waterline_estimate_quantity'];
                    $sumOfQuantity += $item['quantity'];
                    $sumOfNumberOfshipment += $item['number_of_shipment'];
                    $shouldPushSubtotal = true;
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
            ],
            'filterOptions' => http_build_query([
                'transport_schedule_uid' => $transportSchedule->uid,
            ]),
        ];
    }

    private function getWaterlineEstimateQuantityByGoodIdOnBarge($goodId, $bargeId, $scheduleId, $locationToId)
    {
        $waterlineEstimateQuantity = 0;
        $allVoyageBarge = VoyageBarge::with('transportScheduleDetail')->where('transport_schedule_id', $scheduleId)
            ->where('location_to', $locationToId)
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

        return round($waterlineEstimateQuantity, 3);
    }
}
