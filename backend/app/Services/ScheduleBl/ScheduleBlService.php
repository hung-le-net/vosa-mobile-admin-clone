<?php

namespace App\Services\ScheduleBl;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Models\ScheduleBl;
use App\Repositories\ScheduleBl\IScheduleBlRepository;
use App\Repositories\TransportSchedule\ITransportScheduleRepository;
use App\Repositories\VesselVoyage\IVesselVoyageRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class ScheduleBlService extends \App\Services\BaseService implements IScheduleBlService
{
    public function __construct(
        private IScheduleBlRepository $repos,
        private IVesselVoyageRepository $vesselVoyageRepo,
        private ITransportScheduleRepository $transportScheduleRepo,
    ) {
        $this->repos = $repos;
        $this->vesselVoyageRepo = $vesselVoyageRepo;
        $this->transportScheduleRepo = $transportScheduleRepo;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return ScheduleBl
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): ScheduleBl
    {
        try {
            $query = $this->repos->queryOnAField(['id', $id]);
            $query = $this->repos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record)) {
                return $record;
            }

            throw new RecordIsNotFoundException();
        } catch (Exception $e) {
            throw new RecordIsNotFoundException(
                message: 'get single object: ' . json_encode(['id' => $id, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Search list of items
     *
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection<int,ScheduleBl>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['bl_no'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['bl_no']);
                $query = $this->repos->queryOnAField(["upper(bl_no)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], positionalBindings: ['bl_no' => $param]);
            }

            if (isset($rawConditions['transport_schedule_id'])) {
                $scheduleId = $rawConditions['transport_schedule_id'];
                $query = $this->repos->queryOnAField(['transport_schedule_id', $scheduleId]);
            }

            if (isset($rawConditions['good_owner_id'])) {
                $scheduleId = $rawConditions['good_owner_id'];
                $query = $this->repos->queryOnAField(['good_owner_id', $scheduleId]);
            }

            // if (isset($rawConditions['vessel_name'])) {
            //     $param = StringHelper::escapeLikeQueryParameter($rawConditions['vessel_name']);
            //     $query = $this->repos->searchVesselName($query, $param);
            // }

            if (isset($rawConditions['good_direction'])) {
                $query = $this->repos->queryOnAField(['good_direction', $rawConditions['good_direction']]);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->repos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->repos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->repos->with($withs, $query);

            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repos->sort($query, $sort)->get();
            }
            return $query->get();
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'search: ' . json_encode(['conditions' => $rawConditions, 'paging' => $paging, 'withs' => $withs]),
                previous: $e
            );
        }
    }

    /**
     * Create new item
     *
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return ScheduleBl
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): ScheduleBl
    {
        DB::beginTransaction();
        try {
            $transportScheduleId = $param['transport_schedule_id'];
            foreach ($param['items'] as $item) {
                $this->repos->create(
                    [
                        'bl_no' => $item['bl_no'],
                        'transport_schedule_id' => $transportScheduleId,
                        'good_owner_id' => $item['good_owner_id'],
                        'good_id' => $item['good_id'],
                        'reg_quantity' => $item['reg_quantity'],
                        'unloading_quantity' => $item['unloading_quantity'],
                        'warehouse_quantity' => $item['warehouse_quantity'],
                    ],
                    $commandMetaInfo
                );
            }
            $this->transportScheduleRepo->update([
                'id' => $transportScheduleId,
                'step' => 2,
            ]);

            DB::commit();
            return new ScheduleBl();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotSaveToDBException(
                message: 'create: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }

    /**
     * @param int $id
     * @param array $param
     * @param MetaInfo|null $commandMetaInfo
     * @return ScheduleBl
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): ScheduleBl
    {
        DB::beginTransaction();
        try {
            $record = $this->transportScheduleRepo->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            foreach ($param['items'] as $item) {
                $existingRecord = $this->repos->getSingleObject($item['id'])->first();
                if (empty($existingRecord)) {
                    throw new RecordIsNotFoundException();
                }
                $this->repos->update(array_merge($item, ['id' => $existingRecord->id]), $commandMetaInfo);
            }
            DB::commit();
            return new ScheduleBl();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'update: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    /**
     * Delete item from resources
     *
     * @param int $id
     * @param bool $softDelete
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws CannotDeleteDBException
     */
    public function delete(int $id, bool $softDelete = true, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $record = $this->repos->getSingleObject($id)->first();
            if (empty($record)) {
                throw new RecordIsNotFoundException();
            }

            $result = $this->repos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'update: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
                previous: $ex
            );
        }
    }

    /**
     * Force-delete item from resources
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws ActionFailException
     */
    public function forceDelete(int $id): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->repos->forceDelete(id: $id);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'force delete: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }

    /**
     * Restore item from resources
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws ActionFailException
     */
    public function restore(int $id, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            $result = $this->repos->restore(id: $id, meta: $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'restore: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }

    public function updateListDistributeGoodByScheduleBlId($scheduleBlId, $request)
    {
        try {
            DB::beginTransaction();
            $listDistributeGood = $request->get('list_distribute');
            $result = $this->transportScheduleRepo->updateListDistributeGoodByScheduleBlId($scheduleBlId, $listDistributeGood);
            DB::commit();
            return $result;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'update: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function getDestinationPortOptionsByScheduleBlId($scheduleBlId)
    {
        return $this->transportScheduleRepo->getDestinationPortOptionsByScheduleBlId($scheduleBlId);
    }

    public function registerNewScheduleBl($param, $commandMetaInfo)
    {
        DB::beginTransaction();
        try {
            $transportScheduleId = $param['transport_schedule_id'];

            foreach ($param['items'] as $item) {
                // Create ScheduleBL
                $scheduleBl = $this->repos->create(
                    [
                        'bl_no' => $item['bl_no'],
                        'transport_schedule_id' => $transportScheduleId,
                        'good_owner_id' => $item['good_owner_id'],
                        'good_id' => $item['good_id'],
                        'reg_quantity' => $item['reg_quantity'],
                        'unloading_quantity' => $item['unloading_quantity'],
                        'warehouse_quantity' => $item['warehouse_quantity'],
                    ],
                    $commandMetaInfo
                );

                // Create SchedulePort if destination_port_id is provided
                if (isset($item['destination_port_id'])) {
                    \App\Models\SchedulePort::create([
                        'transport_schedule_id' => $transportScheduleId,
                        'schedule_bl_id' => $scheduleBl->id,
                        'location_id' => $item['destination_port_id'],
                        'reg_quantity' => $item['reg_quantity'],
                    ]);
                }
            }

            $this->transportScheduleRepo->update([
                'id' => $transportScheduleId,
                'step' => 2,
            ]);

            DB::commit();
            return new ScheduleBl();
        } catch (\Exception $e) {
            DB::rollBack();
            throw new CannotSaveToDBException(
                message: 'create: ' . json_encode(['param' => $param]),
                previous: $e
            );
        }
    }
}
