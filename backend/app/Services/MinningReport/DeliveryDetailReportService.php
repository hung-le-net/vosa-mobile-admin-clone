<?php

namespace App\Services\MinningReport;

use App\Models\Good;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DeliveryDetailReportService
{
    public function getData($request)
    {
        $reportData = collect([]);

        $voyageBargeId = $request->get('voyage_barge_id');
        $transportScheduleId = $request->get('transport_schedule_id');
        $transportScheduleUid = $request->get('transport_schedule_uid');
        $timeRange = $request->get('time_range');
        $customerId = $request->get('customer_id');
        $carPlate = $request->get('car_plate');
        $goodId = $request->get('good_id');
        $locationToId = $request->get('location_to');

        is_string($timeRange) && $timeRange = json_decode($timeRange);

        $start = $timeRange ? Carbon::parse($timeRange[0])->format('Y-m-d H:i:s') : null;
        $end = $timeRange ? Carbon::parse($timeRange[1])->format('Y-m-d H:i:s') : null;

        $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])
            ->where('uid', $transportScheduleUid)
            ->first();

        if ($transportSchedule == null) {
            $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])
                ->where('id', $transportScheduleId)
                ->first();
        }

        if ($transportSchedule == null) {
            return [
                'tableDataBody' => [],
                'tableDataHeader' => [
                    'transportScheduleName' => 'Không tìm thấy lịch trình',
                    'timeReport' => date('H:i \n\gà\y d/m/Y'),
                    'timeFilterStart' => null,
                    'timeFilterEnd' => null,
                    'customerName' => null,
                    'voyageBargeName' => null,
                    'goodName' => null,
                    'locationToName' => null,
                ],
                'filterOptions' => '',
            ];
        }

        $voyageBarges = VoyageBarge::when($voyageBargeId != null, fn($query) => $query->where('id', $voyageBargeId))
            ->when($locationToId, fn($query) => $query->where('location_to', $locationToId))
            ->where('transport_schedule_id', $transportSchedule->id)
            ->get();

        $counter = 1;

        foreach ($voyageBarges as $voyageBarge) {
            $weighingSlipsQuery = WeighingSlip::with(['carPlate'])->where('voyage_barge_id', $voyageBarge->id);

            if ($start && $end) {
                $weighingSlipsQuery->whereBetween('date_out', [$start, $end]);
            }

            if ($customerId) {
                $weighingSlipsQuery->where('good_owner_id', $customerId);
            }

            if ($goodId) {
                $weighingSlipsQuery->where('good_id', $goodId);
            }

            if ($carPlate) {
                $weighingSlipsQuery->where(function ($query) use ($carPlate) {
                    $query->whereRaw('LOWER(car_plate) LIKE ?', ['%' . strtolower($carPlate) . '%'])
                        ->orWhereRelation('carPlate', DB::raw('LOWER(car_plate)'), 'LIKE', '%' . strtolower($carPlate) . '%');
                });
            }

            $weighingSlips = $weighingSlipsQuery->orderBy('id', 'desc')->get();

            foreach ($weighingSlips as $weighingSlip) {
                $data = [
                    'no' => 1, // Temporary, will be updated after sort
                    ...$weighingSlip->toArray(),
                    'weighing_date_formated' => Carbon::parse($weighingSlip->weighing_date)->format('d/m/Y'),
                    'time_in' => Carbon::parse($weighingSlip->date_in)->format('d/m/Y  H:i:s'),
                    'time_out' => Carbon::parse($weighingSlip->date_out)->format('d/m/Y H:i:s'),
                    'product_path' => 'Sà lan - Xe tải (Barge-Truck)',
                    'warehouse_bl' => '',
                    'car_plate' => $weighingSlip->carPlate ? $weighingSlip->carPlate->car_plate : $weighingSlip->car_plate,
                    'packaging_weight' => round($weighingSlip->packaging_num * $weighingSlip->packaging_weight, 2),
                    'vessel_barge' => $weighingSlip->voyageBarge->transportSchedule->vesselVoyage->voyage_no . '/' . $weighingSlip->voyageBarge->barge->name,
                    'customer_name' => $weighingSlip->customer?->company_name,
                    'partner_name' => $weighingSlip->customer?->company_name,
                    'discharged' => 0,
                    'different_weight' => 0,
                    'grossweight' => round($weighingSlip->grossweight, 2),
                    'tareweight' => round($weighingSlip->tareweight, 2),
                    'netweight' => round($weighingSlip->netweight, 2),
                ];

                $reportData->push($data);
            }
        }

        // sort latest -> oldest
        $reportData = $reportData->sortByDesc('id')->values();

        // Re-assign counter after sort
        foreach ($reportData as $index => $item) {
            $item['no'] = $index + 1;
            $reportData[$index] = $item;
        }

        $subtotal = [
            'no' => 'TỔNG CỘNG',
            'is_subtotal' => true,
            'in_weight' => round($reportData->sum('in_weight'), 2),
            'tareweight' => round($reportData->sum('tareweight'), 2),
            'out_weight' => round($reportData->sum('out_weight'), 2),
            'netweight' => round($reportData->sum('netweight'), 2),
            'discharged' => round($reportData->sum('discharged'), 2),
            'different_weight' => round($reportData->sum('different_weight'), 2),
        ];

        $reportData->push($subtotal);

        $filterOptions = [
            'customer_id' => $customerId,
            'voyage_barge_id' => $voyageBargeId,
            'transport_schedule_uid' => $transportSchedule->uid,
            'car_plate' => $carPlate,
        ];

        if ($timeRange !== null) {
            $filterOptions['time_range'] = json_encode($timeRange);
        }

        $filterQueryString = http_build_query($filterOptions);

        return [
            'tableDataBody' => $reportData,
            'tableDataHeader' => [
                'transportScheduleName' => $transportSchedule->name,
                'timeReport' => date('H:i \\n\\gà\\y d/m/Y'),
                'timeFilterStart' => $start ? Carbon::parse($start)->format('d/m/Y H:i') : null,
                'timeFilterEnd' => $end ? Carbon::parse($end)->format('d/m/Y H:i') : null,
                'customerName' => $customerId && $reportData->count() > 1 ? $reportData->first()['customer_name'] : null,
                'voyageBargeName' => $voyageBargeId ? $voyageBarge->barge->name . ' - ' . $voyageBarge->locationFrom->name . ' - ' . $voyageBarge->locationTo->name . ' - ' . $voyageBarge->barge->status->name : null,
                'goodName' => $goodId ? Good::find($goodId)->name : null,
                'locationToName' => $voyageBarge->locationTo->name,
            ],
            'filterOptions' => $filterQueryString,
        ];
    }
}
