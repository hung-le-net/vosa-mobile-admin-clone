<?php

namespace App\Repositories\ScheduleBl;

use App\Repositories\BaseRepository;
use App\Models\ScheduleBl;

class ScheduleBlRepository extends BaseRepository implements IScheduleBlRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    function getRepositoryModelClass(): string
    {
        return ScheduleBl::class;
    }

    public function createScheduleBl($data)
    {
        return ScheduleBl::updateOrCreate(
            [
                'id' => $data['id'],
            ],
            [
                'bl_no' => $data['bl_no'],
                'transport_schedule_id' => $data['transport_schedule_id'],
                'good_owner_id' => $data['good_owner_id'],
                'good_id' => $data['good_id'],
                'reg_quantity' => $data['reg_quantity'],
                'unloading_quantity' => $data['unloading_quantity'],
                'warehouse_quantity' => $data['warehouse_quantity'],
            ]
        );
    }

    public function deleteBl($id)
    {
        return ScheduleBl::where('transport_schedule_id', $id)->delete();
    }
}
