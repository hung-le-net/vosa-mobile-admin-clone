<?php

namespace App\Repositories\WeighingSlip;

use App\Models\TransportScheduleDetail;
use App\Models\TransportTruck;
use App\Repositories\BaseRepository;
use App\Models\WeighingSlip;

class WeighingSlipRepository extends BaseRepository implements IWeighingSlipRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return WeighingSlip::class;
    }

    public function importWeighingSlip($data, $transportScheduleId)
    {
        foreach ($data as $item) {
            $model = WeighingSlip::updateOrCreate(
                ['slip_number' => $item['slip_number'], 'voyage_barge_id' => $item['voyage_barge_id']],
                $item
            );
            $transportScheduleDetailData = $this->getScheduleDetailData(
                $item['voyage_barge_id'],
                $transportScheduleId,
                $item,
                $model->id
            );
            TransportScheduleDetail::updateOrCreate(
                ['weighing_slip_id' => $model->id, 'voyage_barge_id' => $item['voyage_barge_id']],
                $transportScheduleDetailData
            );
        }
    }

    public function updateTransportScheduleDetail($id, $transportScheduleDetailId)
    {
        return WeighingSlip::where('id', $id)
            ->update(['transport_schedule_detail_id' => $transportScheduleDetailId]);
    }

    private function getScheduleDetailData($voyageBargeId, $transportScheduleId, $weighingSlipData, $weighingSlipId)
    {
        return [
            'schedule_number' => 1,
            'weighing_slip_id' => $weighingSlipId,
            'schedule_id' => $transportScheduleId,
            'voyage_barge_id' => $voyageBargeId,
            'op_date' => $weighingSlipData['date_in'],
            'good_id' => $weighingSlipData['good_id'],
            'discharged' => $weighingSlipData['netweight'] / 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
