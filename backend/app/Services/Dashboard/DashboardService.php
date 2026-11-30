<?php

namespace App\Services\Dashboard;

use App\Models\TransportSchedule;
use App\Models\TransportScheduleDetail;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;
use Illuminate\Support\Carbon;

class DashboardService extends \App\Services\BaseService implements IDashboardService
{
    public function __construct() {}

    public function getGoodDataFromPortOfScheduleId($scheduleId)
    {
        $transportSchedule = TransportSchedule::with(['port.scheduleBl.good', 'port.location', 'transportScheduleDetails'])->find($scheduleId);

        if (!$transportSchedule) {
            return [];
        }

        $uniquePortsWithGoods = [];
        $bargeToTruckQty = 0;
        $vesselToBargeQty = 0;
        $unitName = 'Tấn';

        foreach ($transportSchedule->transportScheduleDetails as $transportScheduleDetail) {
            $bargeToTruckQty = $bargeToTruckQty + $transportScheduleDetail->discharged;
            $vesselToBargeQty = $vesselToBargeQty + $transportScheduleDetail->loaded;
        }

        $voyageBarges = VoyageBarge::where('transport_schedule_id', $transportSchedule->id)->get();
        $voyageBargeIds = $voyageBarges->pluck('id')->toArray();

        $dataByPort = collect([]);

        // $weighingSlips = WeighingSlip::whereIn('voyage_barge_id', $voyageBargeIds)->get();

        foreach ($voyageBarges as $voyageBarge) {

            foreach ($voyageBarge->details as $detail) {

                $goodId = $detail->good_id;
                $locationId = $voyageBarge->locationTo->id;
                $key = $locationId . '-' . $goodId;

                $quantities = $voyageBarges
                    ->where('locationTo.id', $locationId)
                    ->flatMap(fn($voyageBarge) => $voyageBarge->details->where('good_id', $goodId));

                $regQuantity = $quantities->sum('reg_quantity');
                $receiveQuantity = $quantities->sum('receive_quantity');
                $percentLineUp = ($receiveQuantity > 0 && $regQuantity > 0) ? round($receiveQuantity / $regQuantity * 100, 0) : 0;

                if (!isset($dataByGoodOwner[$key])) {
                    $dataByPort[$key] = [
                        'port_name' => $voyageBarge->locationTo->name,
                        'good_id' => $goodId,
                        'good_name' => $detail->good?->name,
                        'reg_quantity' => $regQuantity,
                        'receive_quantity' => $receiveQuantity,
                        'percent_line_up' => $percentLineUp,
                        'unit_name' => 'Tấn',
                    ];
                }
            }
        }

        $finalData = collect([]);

        foreach ($dataByPort as $key => $data) {
            $finalData->push($data);
        }

        return [
            'dataGoodOfPort' => $finalData,
            'bargeToTruckQty' => $bargeToTruckQty,
            'vesselToBargeQty' => $vesselToBargeQty,
            'unitName' => $unitName,
        ];
    }

    private function formatNumber($number)
    {
        $number = (float) $number;
        $rounded = number_format($number, 3, '.', '');
        return (float) $rounded;
    }

    public function getDataByShiftFromEarliestDate($scheduleId, $request)
    {
        $dateFromRequest = Carbon::parse($request->get('date'));
        $currentDate = Carbon::now();
        $xAxisData = [];

        for ($i = 0; $i < 24; $i++) {
            $xAxisData[] = sprintf("%02d:00", $i);
            $xAxisData[] = sprintf("%02d:30", $i);
        }

        if ($dateFromRequest->isSameDay($currentDate)) {
            $xAxisData = array_filter($xAxisData, function ($time) use ($currentDate) {
                [$hour, $minute] = explode(':', $time);
                return $hour < $currentDate->hour || ($hour == $currentDate->hour && $minute <= $currentDate->minute);
            });
            $xAxisData = array_values($xAxisData);
        }

        $legendData = ['Số lượng xếp', 'Số lượng dỡ'];

        $transportSchedule = TransportSchedule::find($scheduleId) ??
            TransportSchedule::where('uid', $scheduleId)->first();

        if (!$transportSchedule) {
            throw new \Exception('Transport schedule not found');
        }

        $voyageBargeIds = VoyageBarge::where('transport_schedule_id', $transportSchedule->id)
            ->pluck('id')
            ->toArray();

        $weighingSlips = WeighingSlip::whereIn('voyage_barge_id', $voyageBargeIds)
            ->get();

        $transportScheduleDetails = TransportScheduleDetail::whereIn('voyage_barge_id', $voyageBargeIds)
            ->get();

        $halfHourlyLoaded = array_fill(0, 49, 0);
        $halfHourlyNetWeight = array_fill(0, 49, 0);

        foreach ($transportScheduleDetails->filter(fn($detail) => $detail->op_date->toDateString() == $dateFromRequest->toDateString()) as $detail) {
            $opDate = Carbon::parse($detail->op_date);
            $opDateHour = $opDate->hour;
            $opDateMinute = $opDate->minute;

            $index = $opDateHour * 2 + ($opDateMinute <= 30 ? 1 : 2);
            $halfHourlyLoaded[$index] += round($detail->loaded, 3);
        }

        foreach ($weighingSlips->filter(fn($slip) => $slip->date_out->toDateString() == $dateFromRequest->toDateString()) as $slip) {
            $slipDate = Carbon::parse($slip->date_out);
            $slipHour = $slipDate->hour;
            $slipMinute = $slipDate->minute;

            $index = $slipHour * 2 + ($slipMinute <= 30 ? 1 : 2);
            $halfHourlyNetWeight[$index] += round($slip->netweight / 1000, 3);
        }

        for ($i = 1; $i < count($halfHourlyNetWeight); $i++) {
            $halfHourlyNetWeight[$i] += $halfHourlyNetWeight[$i - 1]; // Cumulative sum
        }

        for ($i = 1; $i < count($halfHourlyLoaded); $i++) {
            $halfHourlyLoaded[$i] += $halfHourlyLoaded[$i - 1]; // Cumulative sum
        }

        $distinctDates = collect()
            ->merge($weighingSlips->pluck('date_out')->filter()->map(fn($date) => Carbon::parse($date)->toDateString()))
            ->merge($transportScheduleDetails->pluck('op_date')->filter()->map(fn($date) => Carbon::parse($date)->toDateString()))
            ->unique()
            ->sortDesc();

        $filterOptions = $distinctDates->map(fn($date) => [
            'label' => Carbon::parse($date)->format('d/m/Y'),
            'value' => $date,
        ]);

        $filterOptions->prepend([
            'label' => 'Hôm nay',
            'value' => Carbon::now()->toDateString(),
        ]);

        $filterOptions = $filterOptions->unique('value')->values();

        $series = [
            [
                'name' => 'Số lượng xếp',
                'type' => 'line',
                'smooth' => true,
                'emphasis' => [
                    'focus' => 'series',
                ],
                'areaStyle' => [],
                'itemStyle' => [
                    'color' => '#5ab1ef',
                ],
                'data' => array_map([$this, 'formatNumber'], $halfHourlyLoaded),
            ],
            [
                'name' => 'Số lượng dỡ',
                'type' => 'line',
                'emphasis' => [
                    'focus' => 'series',
                ],
                'areaStyle' => [],
                'itemStyle' => [
                    'color' => '#019680',
                ],
                'data' => array_map([$this, 'formatNumber'], $halfHourlyNetWeight),
            ],
        ];

        return [
            'date' => $dateFromRequest->toDateString(),
            'xAxisData' => $xAxisData,
            'legendData' => $legendData,
            'series' => $series,
            'filter' => $dateFromRequest->format('Y-m-d'),
            'filterOption' => $filterOptions,
        ];
    }
}
