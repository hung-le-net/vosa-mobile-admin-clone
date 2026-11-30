<?php

namespace App\Services\MinningReport;

use App\Helpers\Enums\TransportScheduleStatus;
use App\Models\ScheduleBl;
use App\Models\TransportSchedule;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;
use App\Services\MinningReport\BargeStatusReportService;
use App\Services\MinningReport\DeliveryDetailReportService;
use App\Services\MinningReport\SummaryByBargeService;
use App\Services\MinningReport\SummaryByGoodOwnerService;
use App\Services\MinningReport\SummaryByShiftService;
use Carbon\Carbon;

class MinningReportService extends \App\Services\BaseService implements IMinningReportService
{
    public function __construct(
        private DeliveryDetailReportService $deliveryDetailReportService,
        private BargeStatusReportService $bargeStatusReportService,
        private SummaryByBargeService $summaryByBargeService,
        private SummaryByGoodOwnerService $summaryByGoodOwnerService,
        private SummaryByShiftService $summaryByShiftService,
        private ChartSummaryService $chartSummaryService
    ) {}

    public function getDailyReport($request)
    {
        $reportData = [];
        return [];
    }
    public function getBargeStatusReport($transportScheduleId, $request)
    {
        return $this->bargeStatusReportService->getData($transportScheduleId, $request);
    }

    public function getDeliveryDetailReport($request)
    {
        return $this->deliveryDetailReportService->getData($request);
    }

    public function getScheduleMakePlanReport($request)
    {
        if (isset($request['vessel_voyage_id'])) {
            $vesselVoyageId = $request['vessel_voyage_id'];
        }
        if (isset($vesselVoyageId)) {
            $schedules = TransportSchedule::where('vessel_voyage_id', $vesselVoyageId)->with([
                'transportScheduleDetails.voyageBarge.barge.status',
                'transportScheduleDetails.voyageBarge.locationFrom',
                'transportScheduleDetails.voyageBarge.locationTo',
                'transportScheduleDetails.voyageBarge.goodOwner',
            ])->first();
            if ($schedules != null) {
                $voyageBarges = [];
                foreach ($schedules->transportScheduleDetails as $detail) {
                    if ($detail->voyageBarge) {
                        $detail->voyageBarge['discharged'] = $detail->discharged;
                        $voyageBarges[] = $detail->voyageBarge;
                    }
                }
                return $voyageBarges;
            }
        }
        return [];
    }

    public function getScheduleOptions($request)
    {
        $name = $request->get('name');

        $transportSchedules = TransportSchedule::where('status', 1)
            ->when($name, function ($query) use ($name) {
                $query->whereRaw('LOWER(name) LIKE ?', ['%' . strtolower($name) . '%']);
            })
            ->where('status', 1)
            ->orderBy('id', 'desc')
            ->get();

        $transportSchedulesOptions = collect([]);

        foreach ($transportSchedules as $transportSchedule) {
            $transportSchedulesOptions->push([
                'label' => $transportSchedule->name,
                'value' => $transportSchedule->id,
            ]);
        }

        return $transportSchedulesOptions;
    }

    public function getVoyageOptionsByTransportScheduleId($transportScheduleId, $request)
    {

        $voyageBarges = VoyageBarge::where('transport_schedule_id', $transportScheduleId)->get();

        $voyageOptions = collect([]);

        foreach ($voyageBarges as $voyageBarge) {
            $voyageOptions->push([
                'label' => $voyageBarge->barge->name . ' - ' . $voyageBarge->locationFrom->name . ' - ' . $voyageBarge->locationTo->name,
                'value' => $voyageBarge->id,
            ]);
        }

        return $voyageOptions;
    }

    public function getGoodOwnerOptionsByScheduleId($transportScheduleId, $request)
    {
        $scheduleBls = ScheduleBl::with('goodOwner')->where('transport_schedule_id', $transportScheduleId)->get();

        $goodOwnerOptions = collect([]);

        foreach ($scheduleBls as $bl) {
            $goodOwnerOptions->push([
                'label' => $bl->goodOwner->company_name,
                'value' => $bl->goodOwner->id,
            ]);
        }

        return $goodOwnerOptions->unique('value')->values();
    }

    public function getReportDataProductionSummaryByGoodOwner($scheduleId, $request)
    {
        return $this->summaryByGoodOwnerService->getData($scheduleId, $request);
    }

    /*************  ✨ Codeium Command ⭐  *************/
    /**
     * Get report data production summary by barge
     *
     * @param int $scheduleId
     * @param Request $request
     * @return mixed
     */
    public function getReportDataProductionSummaryByBarge($scheduleId, $request)
    {
        return $this->summaryByBargeService->getData($scheduleId, $request);
    }

    public function getReportDataProductionSummaryByShift($scheduleId, $request)
    {
        return $this->summaryByShiftService->getData($scheduleId, $request);
    }

    public function getReportDataProductionSummaryByGoodOwnerChart($scheduleId, $request)
    {
        return $this->chartSummaryService->getDataByShift($scheduleId, $request);
    }

    public function getReportDataProductionSummaryByLocationToChart($scheduleId, $request)
    {
        return $this->chartSummaryService->getDataByPortTarget($scheduleId, $request);
    }

    public function getLastTimeRangeOfWS($transportScheduleId)
    {
        $transportSchdule = TransportSchedule::find($transportScheduleId);

        if ($transportSchdule->status_process == TransportScheduleStatus::IN_PROGRESS) {
            $today = Carbon::now();

            $timeRange = [
                $today->startOfDay()->format('Y-m-d H:i:s'),
                $today->endOfDay()->format('Y-m-d H:i:s'),
            ];

            return $timeRange;
        }

        $vb = VoyageBarge::where('transport_schedule_id', $transportSchdule->id)->get();

        if ($vb->isEmpty()) {
            return [];
        }

        $ws = WeighingSlip::whereIn('voyage_barge_id', $vb->pluck('id'))
            ->latest()
            ->first();

        if ($ws) {
            $dateOut = Carbon::parse($ws->date_out);

            $timeRange = [
                $dateOut->startOfDay()->format('Y-m-d H:i:s'),
                $dateOut->endOfDay()->format('Y-m-d H:i:s'),
            ];

            return $timeRange;
        } else {
            return [];
        }
    }
}
