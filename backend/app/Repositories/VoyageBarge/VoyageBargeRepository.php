<?php

namespace App\Repositories\VoyageBarge;

use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\TransportScheduleDetail;
use App\Models\VoyageBargeDetail;
use App\Models\VoyageBargeDetailCustomer;
use App\Models\WeighingSlip;
use App\Repositories\BaseRepository;
use App\Models\VoyageBarge;

class VoyageBargeRepository extends BaseRepository implements IVoyageBargeRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return VoyageBarge::class;
    }

    public function updateLoaded($id, $total, $add = true)
    {
        if ($add) {
            return VoyageBarge::where('id', $id)->increment('loaded', $total);
        } else {
            return VoyageBarge::where('id', $id)->decrement('loaded', $total);
        }
    }

    public function updateDischarged($id, $total, $add = true)
    {
        if ($add) {
            return VoyageBarge::where('id', $id)->increment('discharged', $total);
        } else {
            return VoyageBarge::where('id', $id)->decrement('discharged', $total);
        }
    }

    public function searchBargeStatus($query, $id)
    {
        return $query->whereHas('barge', function ($q) use ($id) {
            $q->where('barge_status_id', $id);
        });
    }

    public function createVoyageBarge($data)
    {
        return VoyageBarge::updateOrCreate(
            [
                'id' => $data['id'],
            ],
            [
                'barge_id' => $data['barge_id'],
                'barge_status_id' => $data['barge_status_id'] ?? null,
                'transport_schedule_id' => $data['transport_schedule_id'],
                'location_from' => $data['location_from'],
                'location_to' => $data['location_to'],
                'from_date' => $data['from_date'],
                'to_date' => $data['to_date'],
                'reg_quantity' => $data['reg_quantity'] ?? 0,
                'reg_quantity_origin' => $data['reg_quantity'] ?? 0,
                'delivery_quantity' => $data['reg_quantity'] ?? 0,
                'discharged' => 0,
                'loaded' => 0,
            ]
        );
    }

    public function createVoyageBargeDetail($data)
    {
        return VoyageBargeDetail::updateOrCreate(
            [
                'id' => $data['id'],
            ],
            [
                'schedule_bl_id' => ScheduleBl::where('transport_schedule_id', $data['transport_schedule_id'])
                    ->where('bl_no', $data['bl_no'])
                    ->first()->id,
                'voyage_barge_id' => $data['voyage_barge_id'],
                'owner_good_id' => $data['owner_good_id'],
                'good_id' => $data['good_id'],
                'unit_id' => $data['unit_id'],
                'reg_quantity' => $data['reg_quantity'],
                'receive_quantity' => 0,
            ]
        );
    }

    public function createVoyageBargeDetailCustomer($data)
    {
        if (!isset($data['voyage_barge_id'])) {
            throw new \Exception("voyage_barge_id is required for creating VoyageBargeDetailCustomer.");
        }

        return VoyageBargeDetailCustomer::updateOrCreate(
            [
                'voyage_barge_detail_id' => $data['voyage_barge_detail_id'],
                'owner_good_id' => $data['owner_good_id'],
                'schedule_bl_id' => $data['schedule_bl_id'],
                'destination_port_id' => $data['destination_port_id'],
            ],
            [
                'amount' => $data['amount'] ?? 0,
                'partner_id' => $data['partner_id'],
            ]
        );
    }


    public function deleteVoyageBarge($id)
    {
        return VoyageBarge::where('transport_schedule_id', $id)->delete();
    }

    public function reCheckLoaded($id)
    {
        $details = TransportScheduleDetail::where('voyage_barge_id', $id)->get();

        $total = 0;
        foreach ($details as $detail) {
            $total += $detail->loaded;
        }
        VoyageBarge::where('id', $id)->update(['loaded' => $total]);
    }

    public function reCheckDischarged($id)
    {
        $details = TransportScheduleDetail::where('voyage_barge_id', $id)->get();

        $total = 0;
        foreach ($details as $detail) {
            $total += $detail->discharged;
        }
        VoyageBarge::where('id', $id)->update(['discharged' => $total]);
    }

    public function reCheckReceiveQuantity($scheduleBlId, $voyageBargeId)
    {
        $voyageBarge = VoyageBarge::find($voyageBargeId);

        // Lấy tất cả weighing slips theo schedule_bl_id và location_to của voyage barge
        // Cần join với voyage barge để lọc theo location_to
        $slips = WeighingSlip::where('schedule_bl_id', $scheduleBlId)
            ->whereHas('voyageBarge', function ($query) use ($voyageBarge) {
                $query->where('location_to', $voyageBarge->location_to);
            })
            ->get();

        $total = 0;
        foreach ($slips as $slip) {
            $total += $slip->netweight;
        }
        $total = $total / 1000;
        ScheduleBl::where('id', $scheduleBlId)->update(['receive_quantity' => $total]);
        SchedulePort::where('schedule_bl_id', $scheduleBlId)->where('location_id', $voyageBarge->location_to)->update(['receive_quantity' => $total]);

        // Đối với voyage barge cụ thể, chỉ lấy slips của voyage barge đó
        $slipVoyageBarges = WeighingSlip::where('schedule_bl_id', $scheduleBlId)
            ->where('voyage_barge_id', $voyageBargeId)
            ->get();

        $totalVoyageBarge = 0;
        foreach ($slipVoyageBarges as $slip) {
            $totalVoyageBarge += $slip->netweight;
        }

        $totalVoyageBarge = $totalVoyageBarge / 1000;
        VoyageBargeDetail::where('schedule_bl_id', $scheduleBlId)
            ->where('voyage_barge_id', $voyageBargeId)
            ->update(['receive_quantity' => $totalVoyageBarge]);
    }
}
