<?php

namespace App\Services\SchedulePort;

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
use App\Models\SchedulePort;
use App\Models\ScheduleBL;
use App\Repositories\SchedulePort\ISchedulePortRepository;
use App\Repositories\ScheduleBl\IScheduleBlRepository;
use App\Repositories\TransportSchedule\ITransportScheduleRepository;
use App\Repositories\VesselVoyage\IVesselVoyageRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class SchedulePortService extends \App\Services\BaseService implements ISchedulePortService
{
    public function __construct(
        private ISchedulePortRepository $repos,
        private IScheduleBlRepository $scheduleBlRepo,
        private IVesselVoyageRepository $vesselVoyageRepo,
        private ITransportScheduleRepository $transportScheduleRepo,
    ) {
        $this->repos = $repos;
        $this->scheduleBlRepo = $scheduleBlRepo;
        $this->vesselVoyageRepo = $vesselVoyageRepo;
        $this->transportScheduleRepo = $transportScheduleRepo;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return SchedulePort
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): SchedulePort
    {
        try {
            $query = $this->repos->queryOnAField(['id', $id]);
            $query = $this->repos->with($withs, $query);
            $record = $query->first();
            if (!is_null($record))
                return $record;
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
     * @return Collection<int,SchedulePort>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);
            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->repos->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], $query, positionalBindings: ['name' => $param]);
            }
            if (isset($rawConditions['transport_schedule_id'])) {
                $query = $this->repos->queryOnAField(['transport_schedule_id', '=', $rawConditions['transport_schedule_id']], $query);
            }

            if (isset($rawConditions['location_id'])) {
                $query = $this->repos->queryOnAField(['location_id', '=', $rawConditions['location_id']], $query);
            }

            if (isset($rawConditions['good_direction'])) {
                $query = $this->repos->queryOnAField(['good_direction', '=', $rawConditions['good_direction']], $query);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->repos->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->repos->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            if (isset($rawConditions['schedule_bls'])) {
                $query = $this->repos->searchBlList($query, $rawConditions['schedule_bls']);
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
     * @return SchedulePort
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): SchedulePort
    {
        DB::beginTransaction();
        try {
            $transportScheduleId = $param['transport_schedule_id'];

            foreach ($param['items'] as $item) {
                $this->repos->create(
                    [
                        'transport_schedule_id' => $transportScheduleId,
                        'schedule_bl_id' => $item['schedule_bl_id'],
                        'location_id' => $item['location_id'],
                        'reg_quantity' => $item['reg_quantity'],
                    ],
                    $commandMetaInfo
                );
            }
            $this->transportScheduleRepo->update([
                'id' => $transportScheduleId,
                'step' => 3,
            ]);

            DB::commit();
            #2 Return
            return new SchedulePort();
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
     * @return SchedulePort
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): SchedulePort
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
            return new SchedulePort();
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
            if (empty($record))
                throw new RecordIsNotFoundException();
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

    /**
     * Get ports by schedule_bl_id
     *
     * @param int $scheduleBlId
     * @param array<string> $withs
     * @return Collection<int,SchedulePort>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function getByScheduleBlId(int $scheduleBlId, array $withs = []): Collection
    {
        try {
            $query = $this->repos->queryOnAField(['schedule_bl_id', '=', $scheduleBlId]);
            $query = $this->repos->with($withs, $query);
            return $query->get();
        } catch (\Exception $ex) {
            throw new ActionFailException(
                message: 'getByScheduleBlId: ' . json_encode(['scheduleBlId' => $scheduleBlId]),
                previous: $ex
            );
        }
    }

    /**
     * Create a single schedule port
     *
     * @param array $data
     * @param MetaInfo|null $commandMetaInfo
     * @return \App\Models\SchedulePort
     * @throws CannotSaveToDBException
     */
    public function createSinglePort(array $data, MetaInfo $commandMetaInfo = null): \App\Models\SchedulePort
    {
        DB::beginTransaction();
        try {
            // Get transport_schedule_id from schedule_bl
            $scheduleBlQuery = $this->scheduleBlRepo->getSingleObject($data['schedule_bl_id']);
            $scheduleBl = $scheduleBlQuery ? $scheduleBlQuery->first() : null;

            if ($scheduleBl) {
                $data['transport_schedule_id'] = $scheduleBl->transport_schedule_id;
            }

            $port = $this->repos->create($data, $commandMetaInfo);
            DB::commit();
            return $port;
        } catch (Throwable $ex) {
            DB::rollBack();
            throw new CannotSaveToDBException(
                message: 'Cannot save schedule port: ' . json_encode($data),
                previous: $ex
            );
        }
    }

    /**
     * Update a single schedule port
     *
     * @param int $id
     * @param array $data
     * @param MetaInfo|null $commandMetaInfo
     * @return \App\Models\SchedulePort
     * @throws CannotUpdateDBException
     */
    public function updateSinglePort(int $id, array $data, MetaInfo $commandMetaInfo = null): \App\Models\SchedulePort
    {
        DB::beginTransaction();
        try {
            // Find the port first
            $port = $this->repos->getSingleObject($id)->first();
            if (!$port) {
                throw new RecordIsNotFoundException('Schedule port not found');
            }

            // Check if reg_quantity is less than receive_quantity
            if (isset($data['reg_quantity']) && $port->receive_quantity > 0) {
                if ($data['reg_quantity'] < $port->receive_quantity) {
                    throw new \Exception('Reg quantity cannot be less than received quantity (' . $port->receive_quantity . ')');
                }
            }

            // Add ID to data for update
            $data['id'] = $id;
            $updatedPort = $this->repos->update($data, $commandMetaInfo);
            DB::commit();
            return $updatedPort;
        } catch (Throwable $ex) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'Cannot update schedule port: ' . json_encode(['id' => $id, 'data' => $data]),
                previous: $ex
            );
        }
    }

    /**
     * Delete a single schedule port
     *
     * @param int $id
     * @param MetaInfo|null $commandMetaInfo
     * @return bool
     * @throws CannotDeleteDBException
     */
    public function deleteSinglePort(int $id, MetaInfo $commandMetaInfo = null): bool
    {
        DB::beginTransaction();
        try {
            // Find the port first
            $port = $this->repos->getSingleObject($id)->first();
            if (!$port) {
                throw new RecordIsNotFoundException('Schedule port not found');
            }

            // Check if port has received quantity
            if ($port->receive_quantity > 0) {
                throw new \Exception('Cannot delete port with received quantity');
            }

            $result = $this->repos->delete($id, false, $commandMetaInfo);
            DB::commit();
            return $result;
        } catch (Throwable $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'Cannot delete schedule port: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }
}
