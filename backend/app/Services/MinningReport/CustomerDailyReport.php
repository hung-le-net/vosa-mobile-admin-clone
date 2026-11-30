<?php
namespace App\Services\MinningReport;

use App\Helpers\Enums\ReportTypeEnum;
use App\Models\Report;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use Carbon\Carbon;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Log;
use Str;

class CustomerDailyReport
{
    public function getData($transportScheduleId, $request = null)
    {
        $reportData = collect([]);

        $colSpanConfigIsSubtitle = [
            'row_span_no' => 2,
            'row_span_receiver' => 0,
            'row_span_destination_port' => 0,
            'row_span_waterline_estimate_quantity' => 1,
            'row_span_quantity' => 1,
            'row_span_receive_quantity' => 1,
            'row_span_remaining' => 1,
            'row_span_good_owner' => 1,
            'row_span_good_name' => 1,
            'row_span_barge_id' => 1,
            'col_span_no' => 6,
            'col_span_barge_id' => 0,
            'col_span_receiver' => 0,
            'col_span_destination_port' => 0,
            'col_span_waterline_estimate_quantity' => 1,
            'col_span_quantity' => 1,
            'col_span_receive_quantity' => 1,
            'col_span_remaining' => 1,
            'col_span_good_owner' => 0,
            'col_span_good_name' => 0,
        ];

        $colSpanConfigNormal = [
            'row_span_no' => 1,
            'row_span_receiver' => 1,
            'row_span_destination_port' => 1,
            'row_span_waterline_estimate_quantity' => 1,
            'row_span_quantity' => 1,
            'row_span_receive_quantity' => 1,
            'row_span_remaining' => 1,
            'row_span_good_owner' => 1,
            'row_span_good_name' => 1,
            'row_span_barge_id' => 1,
            'col_span_no' => 1,
            'col_span_barge_id' => 1,
            'col_span_receiver' => 1,
            'col_span_destination_port' => 1,
            'col_span_waterline_estimate_quantity' => 1,
            'col_span_quantity' => 1,
            'col_span_receive_quantity' => 1,
            'col_span_remaining' => 1,
            'col_span_good_owner' => 1,
            'col_span_good_name' => 1,

        ];

        $transportSchedule = TransportSchedule::with(['vesselVoyage', 'vesselVoyage.vessel'])->find($transportScheduleId);
        $vesselName = $transportSchedule->vesselVoyage->vessel->name;

        $voyageBarges = VoyageBarge::with(['details.good', 'details.goodOwner', 'barge', 'locationTo', 'transportScheduleDetail', 'barge.status'])
            ->where('transport_schedule_id', $transportScheduleId)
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

                $waterlineDeliveryEstimateQuantity = $totalRegQuantity > 0
                ? round(($regQuantity / $totalRegQuantity) * $totalDeliveryQuantity, 3)
                : 0;

                $remainingQuantity = round($waterlineDeliveryEstimateQuantity - $receiveQuantity, 3);

                $key = "{$goodId}-{$portTarget}-{$goodOwnerId}-{$voyageBarge->barge_id}";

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
                    'reg_quantity' => $regQuantity,
                    'receive_quantity' => $receiveQuantity,
                    'waterline_delivery_estimate_quantity' => $waterlineDeliveryEstimateQuantity,
                    'remaining_quantity' => $remainingQuantity,
                    'extract' => true,
                    'is_subtotal' => false,
                    'loaded' => $totalDeliveryQuantity,
                    'total_reg' => $totalRegQuantity,
                    'regQuantity' => $regQuantity,
                    'percent' => ($regQuantity / $totalRegQuantity) * $totalDeliveryQuantity,
                    'detail_id' => $detail->id,
                    'bg_color' => $voyageBarge->barge_status?->color,
                    ...$colSpanConfigNormal,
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
            $goodCount = $goodGroup->count(); // Tính tổng số dòng cho loại hàng hiện tại
            $isFirstForGood = true;

            foreach ($goodGroup->sortBy('port_target') as $item) {
                if ($isFirstForGood) {
                    $item['row_span_good_id'] = $goodCount;
                    $isFirstForGood = false;
                } else {
                    $item['row_span_good_id'] = 0;
                }

                $result->push($item);
            }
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
            'bg_color' => '#fff',
            'row_span' => 5,
            ...$colSpanConfigIsSubtitle,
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
            'data_table_body' => $result,
            'data_table_header' => [
                'vessel_name' => $vesselName,
                'report_at' => Carbon::now(),
            ],
        ];
    }

    public function createReport($transportScheduleId)
    {
        try {
            $uid = Str::uuid()->toString();
            $dateReport = Carbon::now();

            $transportSchedule = TransportSchedule::findOrFail($transportScheduleId);

            $reportData = $this->getData($transportScheduleId);

            $reportTableContent = Blade::render('email.report.customer-daily-report', ['reportData' => $reportData]);

            $report = new Report();
            $report->uid = $uid;
            $report->transport_schedule_id = $transportScheduleId;
            $report->report_date = $dateReport;
            $report->report_type = ReportTypeEnum::CUSTOMER_DAILY_REPORT;
            $report->report_data = $reportTableContent;
            $report->save();

            return $report;
        } catch (\Exception $e) {
            Log::error('Error creating report: ' . $e->getMessage());
            throw $e;
        }

    }
}
