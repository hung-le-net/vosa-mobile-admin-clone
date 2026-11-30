<?php

namespace App\Services\ClientDashboard;

use App\Helpers\Enums\LocationTypes;
use App\Models\Location;
use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\TransportSchedule;
use App\Models\TransportScheduleDetail;
use App\Models\VoyageBarge;
use App\Models\WeighingSlip;

class ClientDashboardService extends \App\Services\BaseService implements IClientDashboardService
{
    public function __construct()
    {}

    public function getDataAnalysisofCurrentClient($request)
    {
        $user = auth()->user();
        $transportScheduleId = $user->transport_schedule_id;
        $transportSchedule = TransportSchedule::find($transportScheduleId);

        // Get data card schedule bl
        $allSheduleBlData = ScheduleBl::where('transport_schedule_id', $transportScheduleId)->get();

        $onPort = 0;
        $onBerth = 0;
        $onArchor = 0;
        $onBuoy = 0;

        $portRegQty = 0;
        $berthRegQty = 0;
        $anchorRegQty = 0;

        $portReceiveQty = 0;
        $berthReceiveQty = 0;
        $anchorReceiveQty = 0;

        $portRmnQty = 0;
        $berthRmnQty = 0;
        $anchorRmnQty = 0;

        $scheduleBlIds = $allSheduleBlData->pluck('id')->toArray();

        $locationIsPort = Location::where('type', LocationTypes::PORT)->get();
        if ($locationIsPort) {
            $locationIdsIsPort = $locationIsPort->pluck('id')->toArray();
            $SchedulePortPort = SchedulePort::whereIn('schedule_bl_id', $scheduleBlIds)->whereIn('location_id', $locationIdsIsPort)->get();
            $voyageBargeIsPort = VoyageBarge::with('details')->whereIn('location_to', $locationIdsIsPort)->where('transport_schedule_id', $transportScheduleId)->get();
            $voyageBargeIds = $voyageBargeIsPort->pluck('id')->toArray();
            $transportScheduleDetailIsPort = TransportScheduleDetail::whereIn('voyage_barge_id', $voyageBargeIds)->get();
            $onPort = $SchedulePortPort->count();
            // reg qty sum detail
            $regQuantitySum = $transportSchedule->total_production;

            $portRegQty = $regQuantitySum;
            $portReceiveQty = $transportScheduleDetailIsPort->sum('discharged');
            $portRmnQty = $portRegQty - $portReceiveQty;
        }

        $locationIsBerth = Location::where('type', LocationTypes::BEARTH)->get();
        if ($locationIsBerth) {
            $locationIdsIsBerth = $locationIsBerth->pluck('id')->toArray();
            $SchedulePortBerth = SchedulePort::whereIn('schedule_bl_id', $scheduleBlIds)->whereIn('location_id', $locationIdsIsBerth)->get();
            $voyageBargeIsBerth = VoyageBarge::with('details')->whereIn('location_to', $locationIdsIsBerth)->where('transport_schedule_id', $transportScheduleId)->get();
            $voyageBargeIds = $voyageBargeIsBerth->pluck('id')->toArray();
            $transportScheduleDetailIsBerth = TransportScheduleDetail::whereIn('voyage_barge_id', $voyageBargeIds)->get();
            $onBerth = $SchedulePortBerth->count();
            $berthRegQty = $transportSchedule->total_production;
            $berthReceiveQty = $transportScheduleDetailIsBerth->sum('discharged');
            $berthRmnQty = $berthRegQty - $berthReceiveQty;
        }

        $locationIsAnchor = Location::where('type', LocationTypes::ANCHOR)->get();
        if ($locationIsAnchor) {
            $locationIdsIsAnchor = $locationIsAnchor->pluck('id')->toArray();
            $SchedulePortArchor = SchedulePort::whereIn('schedule_bl_id', $scheduleBlIds)->get();
            $voyageBargeIsAnchor = VoyageBarge::with('details')->where('transport_schedule_id', $transportScheduleId)->get();
            $voyageBargeIds = $voyageBargeIsAnchor->pluck('id')->toArray();
            $transportScheduleDetailIsAnchor = TransportScheduleDetail::whereIn('voyage_barge_id', $voyageBargeIds)->get();
            $onArchor = $SchedulePortArchor->count();
            $regQuantitySum = $transportSchedule->total_production;
            $anchorRegQty = $regQuantitySum;
            $anchorReceiveQty = $transportScheduleDetailIsAnchor->sum('loaded');
            $anchorRmnQty = $anchorRegQty - $anchorReceiveQty;
        }

        $locationIsBuoy = Location::where('type', LocationTypes::BUOY)->get();
        if ($locationIsBuoy) {
            $locationIdsIsBuoy = $locationIsBuoy->pluck('id')->toArray();
            $SchedulePortBuoy = SchedulePort::whereIn('schedule_bl_id', $scheduleBlIds)->whereIn('location_id', $locationIdsIsBuoy)->get();
            $onBuoy = $SchedulePortBuoy->count();
        }

        $totalScheduleBl = count($allSheduleBlData);

        $dataCardScheduleBl = [
            'total' => $totalScheduleBl,
            'onAnchor' => $onArchor,
            'onBerth' => $onBerth,
            'onPort' => $onPort,
            'onBuoy' => $onBuoy,
        ];

        $dataCardPort = [
            'regQuantity' => $portRegQty,
            'receiveQuantity' => $portReceiveQty,
            'rmnQuantity' => $portRmnQty,
            'type' => LocationTypes::PORT,
        ];

        $dataCardBerth = [
            'regQuantity' => $berthRegQty,
            'receiveQuantity' => $berthReceiveQty,
            'rmnQuantity' => $berthRmnQty,
            'type' => LocationTypes::BERTH,
        ];

        $dataCardAnchor = [
            'regQuantity' => $anchorRegQty,
            'receiveQuantity' => $anchorReceiveQty,
            'rmnQuantity' => $anchorRmnQty,
            'type' => LocationTypes::ANCHOR,
        ];

        return [
            'dataCardScheduleBl' => $dataCardScheduleBl,
            'dataCardQtyPortType' => [
                'dataCardPort' => $dataCardPort,
                // 'dataCardBerth' => $dataCardBerth,
                'dataCardAnchor' => $dataCardAnchor,
            ],
        ];
    }

    public function getScheduleBl($request)
    {
        $user = auth()->user();
        $transportScheduleId = $user->transport_schedule_id;

        // Split 'from-to' into separate variables
        $fromTo = $request->get('from_to', '');
        list($from, $to) = explode('-', $fromTo . '-');

        // Get good_id and time_range from the request
        $goodId = $request->get('good_id', null);
        $timeRange = $request->get('time_range', []);
        $startDate = $timeRange[0] ?? null;
        $endDate = $timeRange[1] ?? null;

        // Fetch VoyageBarge records with filters
        $voyageBarges = VoyageBarge::with(['details', 'transportScheduleDetail', 'barge', 'locationFrom', 'locationTo'])
            ->when($from && $to, function ($query) use ($from, $to) {
                $query->where('location_from', $from)
                    ->where('location_to', $to);
            })
            ->when($goodId, function ($query) use ($goodId) {
                $query->whereHas('details', function ($subQuery) use ($goodId) {
                    $subQuery->where('good_id', $goodId);
                });
            })
            ->where('transport_schedule_id', $transportScheduleId)
            ->get();

        // Initialize temporary array to store grouped data
        $groupedData = [];
        $dataByGoodOwner = [];

        foreach ($voyageBarges as $voyageBarge) {
            $goodIdFromRequest = $request->get('good_id', null);
            if ($goodIdFromRequest) {
                $filteredDetails = $voyageBarge->details->filter(function ($detail) use ($goodIdFromRequest) {
                    return $detail->good_id == $goodIdFromRequest;
                });
            } else {
                $filteredDetails = $voyageBarge->details;
            }

            foreach ($filteredDetails as $detail) {
                $goodId = $detail->good_id;
                $ownerGoodId = $detail->goodOwner->id;
                $regQty = $voyageBarges
                    ->where('location_to', $voyageBarge->locationTo->id)
                    ->pluck('details')
                    ->flatten()
                    ->where('good_id', $goodId)
                    ->where('owner_good_id', $ownerGoodId)
                    ->sum('reg_quantity');

                $totalReceiveQuantity = WeighingSlip::whereIn('voyage_barge_id', $voyageBarges->where('location_to', $voyageBarge->locationTo->id)->pluck('id'))
                    ->where('good_id', $goodId)->where('good_owner_id', $ownerGoodId)
                    ->when($startDate && $endDate, function ($query) use ($startDate, $endDate) {
                        $query->whereBetween('date_out', [$startDate, $endDate]);
                    })
                    ->sum('netweight') / 1000;

                if (!isset($dataByGoodOwner[$goodId])) {
                    $dataByGoodOwner[$goodId] = [];
                }

                $key = $ownerGoodId . '-' . $voyageBarge->locationTo->id;

                if (!isset($dataByGoodOwner[$goodId][$key])) {
                    $dataByGoodOwner[$goodId][$key] = [
                        'receiver' => $detail->goodOwner->company_name,
                        'destination_port' => $voyageBarge->locationTo->name,
                        'reg_quantity' => $regQty,
                        'quantity' => $totalReceiveQuantity,
                        'remaining' => 'Finish/Kết thúc',
                        'children' => [],
                        'good_id' => $detail->good_id,
                        'good_name' => $detail->good->name,
                        'owner_good_id' => $ownerGoodId,
                        'percent_discharged' => round(round($totalReceiveQuantity, 3) / $regQty * 100, 0),
                    ];
                }
            }
        }

        $finalData = collect();

        foreach ($dataByGoodOwner as $goodId => $goodOwnerData) {

            foreach ($goodOwnerData as $ownerGoodId => $item) {
                $finalData->push($item);

            }
        }

        return $finalData;
    }

    public function getGoodOptionsInVoyageBarges($request)
    {
        $user = auth()->user();
        $transportScheduleId = $user->transport_schedule_id;

        $voyageBarges = VoyageBarge::with(['details.good', 'locationFrom', 'locationTo'])
            ->where('transport_schedule_id', $transportScheduleId)
            ->get();

        $goodOptions = [];
        $bargeJourneyOptions = [];
        $goodIds = [];

        foreach ($voyageBarges as $voyageBarge) {
            foreach ($voyageBarge->details as $detail) {
                if (isset($detail->good)) {
                    if (!in_array($detail->good_id, $goodIds)) {
                        $goodOptions[] = [
                            'value' => $detail->good_id,
                            'label' => $detail->good->name,
                        ];
                        $goodIds[] = $detail->good_id;
                    }
                }
            }

            if (isset($voyageBarge->locationFrom) && isset($voyageBarge->locationTo)) {
                $journeyKey = $voyageBarge->location_from . '-' . $voyageBarge->location_to;
                if (!isset($bargeJourneyOptions[$journeyKey])) {
                    $bargeJourneyOptions[$journeyKey] = [
                        'value' => $journeyKey,
                        'label' => "{$voyageBarge->locationFrom->name} - {$voyageBarge->locationTo->name}",
                    ];
                }
            }
        }

        $bargeJourneyOptions = array_values($bargeJourneyOptions);

        return [
            'goodOptions' => $goodOptions,
            'bargeJourneyOptions' => $bargeJourneyOptions,
        ];
    }

}
