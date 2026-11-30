<?php

namespace App\Repositories\TransportSchedule;

use App\Helpers\Enums\TransportScheduleStatus;
use App\Models\ScheduleBl;
use App\Models\SchedulePort;
use App\Models\TransportSchedule;
use App\Models\VoyageBargeDetailCustomer;
use App\Repositories\BaseRepository;
use Str;

class TransportScheduleRepository extends BaseRepository implements ITransportScheduleRepository
{
    /**
     * get corresponding model class name
     * @return string
     */
    public function getRepositoryModelClass(): string
    {
        return TransportSchedule::class;
    }

    public function searchVesselName($query, $name)
    {
        return $query->whereHas('vesselVoyage', function ($query) use ($name) {
            $query->whereHas('vessel', function ($query) use ($name) {
                $query->where('name', 'LIKE', "%$name%");
            });
        });
    }
    public function searchVesselId($query, $id)
    {
        return $query->whereHas('vesselVoyage', function ($query) use ($id) {
            $query->whereHas('vessel', function ($query) use ($id) {
                $query->where('id', $id);
            });
        });
    }

    public function updateTotalProductionActual($id, $total, $add = true)
    {
        if ($add) {
            return TransportSchedule::where('id', $id)->increment('total_production_actual', $total);
        } else {
            return TransportSchedule::where('id', $id)->decrement('total_production_actual', $total);
        }
    }

    public function searchStatusSchedule($query, $status)
    {
        if ($status == TransportScheduleStatus::NOT_STARTED) {
            $query->whereDate('date_start', '>', now());
        } else if ($status == TransportScheduleStatus::IN_PROGRESS) {
            $query->whereDate('date_start', '<=', now())->whereDate('date_end', '>=', now());
        } else if ($status == TransportScheduleStatus::FINISHED) {
            $query->whereDate('date_end', '<', now());
        }

        return $query;
    }

    public function createSchedule($data)
    {
        return TransportSchedule::updateOrCreate(
            [
                'id' => $data['id'],
            ],
            [
                'uid' => Str::uuid()->toString(),
                'name' => $data['name'],
                'voyage_vessel' => $data['voyage_vessel'],
                'vessel_voyage_id' => $data['vessel_voyage_id'],
                'date_start' => $data['date_start'],
                'date_end' => $data['date_end'],
                'total_production' => $data['total_production'] ?? 0,
                'total_production_actual' => 0,
                'good_direction' => $data['good_direction'],
                'location_id' => isset($data['location_id']) ? $data['location_id'] : null,
                'step' => $data['step'],
                'status' => $data['status'],
                'allow_update_ws_time' => $data['allow_update_ws_time'] ?? 24,
            ]
        );
    }

    public function updateActive($id)
    {
        $schedule = TransportSchedule::where('id', $id)->first();
        if ($schedule->status_process === TransportScheduleStatus::NOT_STARTED) {
            TransportSchedule::where('id', $id)->update([
                'status_process' => TransportScheduleStatus::IN_PROGRESS,
            ]);
        }
    }

    public function updateListDistributeGoodByScheduleBlId($scheduleBlId, $newListDistributeGood)
    {
        $scheduleBl = ScheduleBl::findOrFail($scheduleBlId);

        $newListDistributeGood = collect($newListDistributeGood);
        $oldListDistributeGood = $scheduleBl->voyageBargeDetailCustomers;

        $newListDistributeGood->each(function ($newItem) use ($oldListDistributeGood, $scheduleBl) {
            if (array_key_exists('id', $newItem) && $newItem['id'] !== null) {
                $existingItem = $oldListDistributeGood->firstWhere('id', $newItem['id']);
                if ($existingItem) {
                    $existingItem->update($newItem);
                }
            } else {
                $newItem['schedule_bl_id'] = $scheduleBl->id;
                $newItem['transport_schedule_id'] = $scheduleBl->transport_schedule_id;
                VoyageBargeDetailCustomer::create($newItem);
            }
        });

        $oldListDistributeGood->whereNotIn('id', $newListDistributeGood->pluck('id'))
            ->each(fn(VoyageBargeDetailCustomer $item) => $item->delete());

        return $scheduleBl;
    }

    public function getDestinationPortOptionsByScheduleBlId($scheduleBlId)
    {
        $scheduleBl = ScheduleBl::findOrFail($scheduleBlId);

        $schedulePorts = SchedulePort::with('location')->where('schedule_bl_id', $scheduleBl->id)->get();

        $destinationPortOptions = collect([]);

        foreach ($schedulePorts as $schedulePort) {
            $destinationPortOptions->push([
                'value' => (int) $schedulePort->location->id,
                'label' => $schedulePort->location->name,
            ]);
        }

        // unique
        $destinationPortOptions = $destinationPortOptions->unique('value');

        return $destinationPortOptions;
    }
}
