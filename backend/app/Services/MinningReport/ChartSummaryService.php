<?php

namespace App\Services\MinningReport;

use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;
use Carbon\Carbon;

class ChartSummaryService
{
    public function getDataByShift($scheduleId, $request)
    {
        $transportSchedule = TransportSchedule::find($scheduleId) ?? TransportSchedule::where('uid', $scheduleId)->first();

        if (!$transportSchedule) {
            throw new \Exception('Transport schedule not found');
        }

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

        $voyageBargeIds = VoyageBarge::where('transport_schedule_id', $transportSchedule->id)
            ->pluck('id')
            ->toArray();

        $weighingSlips = WeighingSlip::whereIn('voyage_barge_id', $voyageBargeIds)
            ->orderBy('date_out')
            ->get();

        $weighingDates = $weighingSlips->pluck('weighing_date')
            ->map(fn($date) => Carbon::parse($date))
            ->sort()
            ->map(fn($date) => $date->format('d-m-Y'))
            ->unique()
            ->values();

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

        $intervals = collect();

        $weighingDates = $weighingDates->sort(function ($a, $b) {
            return Carbon::createFromFormat('d-m-Y', $a)->lt(Carbon::createFromFormat('d-m-Y', $b)) ? -1 : 1;
        });

        $weighingDates->each(function ($date) use (&$intervals, $shifts) {
            $shifts->each(function ($shift) use (&$intervals, $date) {
                $start = Carbon::parse($date . ' ' . $shift['from']);
                $end = Carbon::parse($date . ' ' . $shift['to']);

                if ($end->lessThan($start)) {
                    $end->addDay();
                }

                $intervals->push([
                    'shift_type' => $shift['type'],
                    'date' => $date,
                    'start' => $start,
                    'end' => $end,
                    'display_from' => $shift['display_from'],
                    'display_to' => $shift['display_to'],
                ]);
            });
        });

        $results = [];

        $intervals->each(function ($interval) use (&$results, $weighingSlips) {
            $shiftSlips = $weighingSlips->filter(function ($slip) use ($interval) {
                $slipTime = Carbon::parse($slip->date_out);
                return $slipTime->between($interval['start'], $interval['end']);
            });

            $totalNetWeight = $shiftSlips->sum('netweight') / 1000;

            if ($totalNetWeight > 0) {
                $key = $interval['start']->format('d/m') . ' (' . $interval['display_from'] . '-' . $interval['display_to'] . ')';
                $results[$key] = round($totalNetWeight, 3);
            }
        });

        $processedResults = array_map(function ($key, $value) {
            return [
                'label' => $key,
                'netWeight' => $value,
            ];
        }, array_keys($results), $results);

        return $processedResults;
    }

    public function getDataByPortTarget($scheduleId, $request)
    {
        $transportSchedule = TransportSchedule::find($scheduleId) ?? TransportSchedule::where('uid', $scheduleId)->first();

        if (!$transportSchedule) {
            throw new \Exception('Transport schedule not found');
        }

        $voyageBarges = VoyageBarge::where('transport_schedule_id', $transportSchedule->id)->get();

        $weighingSlips = WeighingSlip::whereIn('voyage_barge_id', $voyageBarges->pluck('id'))
            ->with('voyageBarge.locationTo')
            ->orderBy('date_out')
            ->get();

        $weighingDates = $weighingSlips->pluck('weighing_date')
            ->map(fn($date) => Carbon::parse($date))
            ->sort()
            ->map(fn($date) => $date->format('d-m-Y'))
            ->unique()
            ->values();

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

        $intervals = collect();

        $weighingDates->each(function ($date) use (&$intervals, $shifts) {
            $shifts->each(function ($shift) use (&$intervals, $date) {
                $start = Carbon::parse($date . ' ' . $shift['from']);
                $end = Carbon::parse($date . ' ' . $shift['to']);

                if ($end->lessThan($start)) {
                    $end->addDay();
                }

                $intervals->push([
                    'label' => $date . ' (' . $shift['display_from'] . '-' . $shift['display_to'] . ')',
                    'shift_type' => $shift['type'],
                    'date' => $date,
                    'start' => $start,
                    'end' => $end,
                    'display_from' => $shift['display_from'],
                    'display_to' => $shift['display_to'],
                ]);
            });
        });

        $results = [];

        $intervals->each(function ($interval) use (&$results, $weighingSlips) {
            $shiftSlips = $weighingSlips->filter(function ($slip) use ($interval) {
                $slipTime = Carbon::parse($slip->date_out);
                return $slipTime->between($interval['start'], $interval['end']);
            });

            $totalNetWeight = $shiftSlips->sum('netweight') / 1000;

            if ($totalNetWeight > 0) {
                $key = $interval['start']->format('d/m') . ' (' . $interval['display_from'] . '-' . $interval['display_to'] . ')';
                $results[$key] = round($totalNetWeight, 3);
            }
        });

        $processedData = $this->processWeighingSlipsByIntervals($weighingSlips, $intervals);

        return $processedData;
    }
    private function processWeighingSlipsByIntervals($weighingSlips, $intervals)
    {
        $intervals = $intervals
            ->sortBy(fn($interval) => Carbon::createFromFormat('d-m-Y', $interval['date']))
            ->values();

        $processedData = [
            'xAxis' => $intervals->pluck('label')->toArray(),
            'series' => [],
            'legendData' => [],
        ];

        $portData = [];

        foreach ($intervals as $index => $interval) {
            $key = $interval['label'];
            $intervalSlips = $weighingSlips->filter(fn($slip) => Carbon::parse($slip->date_out)->between($interval['start'], $interval['end']));

            if ($intervalSlips->isEmpty()) {
                continue;
            }

            $groupedByPort = $intervalSlips->groupBy(fn($slip) => $slip->voyageBarge->locationTo->name ?? 'Unknown');

            foreach ($groupedByPort as $portName => $slips) {
                if (!isset($portData[$portName][$key])) {
                    $portData[$portName][$key] = array_fill(0, count($processedData['xAxis']), 0);
                    $processedData['legendData'][] = $portName;
                }

                $portData[$portName][$key] = round($slips->sum('netweight') / 1000, 3);
            }
        }

        $newXAxis = collect($portData)
            ->flatMap(fn($values) => array_keys($values))
            ->unique()
            ->sort(fn($a, $b) => Carbon::createFromFormat('d-m-Y (H:i-H:i)', $a)->lt(Carbon::createFromFormat('d-m-Y (H:i-H:i)', $b)) ? -1 : 1)
            ->values()
            ->toArray();

        $newSeries = [];

        foreach ($portData as $portName => $values) {
            $seriesData = array_map(fn($xAxisLabel) => $values[$xAxisLabel] ?? 0, $newXAxis);

            $newSeries[] = [
                'name' => $portName,
                'type' => 'bar',
                'data' => $seriesData,
                'emphasis' => ['focus' => 'series'],
            ];
        }

        $processedData['xAxis'] = $newXAxis;
        $processedData['series'] = $newSeries;

        return $processedData;
    }

}
