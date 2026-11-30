<?php

namespace App\Services\Location;

use App\DataResources\PaginationInfo;
use App\DataResources\SortInfo;
use App\Exceptions\Business\ActionFailException;
use App\Exceptions\DB\CannotDeleteDBException;
use App\Exceptions\DB\CannotSaveToDBException;
use App\Exceptions\DB\CannotUpdateDBException;
use App\Exceptions\DB\RecordIsNotFoundException;
use App\Helpers\Common\MetaInfo;
use App\Helpers\Enums\ActivityLogEnum;
use App\Helpers\Enums\DeviceStatus;
use App\Helpers\Filters\BasicFilter;
use App\Helpers\Utils\StringHelper;
use App\Repositories\Device\IDeviceRepository;
use App\Repositories\DevicePosition\IDevicePositionRepository;
use App\Repositories\Location\ILocationRepository;
use App\Repositories\VoyageBargeLog\IVoyageBargeLogRepository;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Support\Facades\DB;
use App\Models\Location;

class LocationService extends \App\Services\BaseService implements ILocationService
{
    private ?ILocationRepository $repo = null;

    public function __construct(
        ILocationRepository $repos,
        private IDevicePositionRepository $devicePositionRepo,
        private IDeviceRepository $deviceRepos,
        private IVoyageBargeLogRepository $voyageBargeLogRepo,
    ) {
        $this->repo = $repos;
        $this->devicePositionRepo = $devicePositionRepo;
        $this->deviceRepos = $deviceRepos;
        $this->voyageBargeLogRepo = $voyageBargeLogRepo;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return Location
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): Location
    {
        try {
            $query = $this->repo->queryOnAField(['id', $id]);
            $query = $this->repo->with($withs, $query);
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
     * @return Collection<int,DanhMuc>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repo->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['name'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['name']);
                $query = $this->repo->queryOnAField(["upper(name)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['name' => $param]);
            }
            if (isset($rawConditions['address'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['address']);
                $query = $this->repo->queryOnAField(["upper(address)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['address' => $param]);
            }

            if (isset($rawConditions['type'])) {
                $query = $this->repo->queryOnAField(['type', '=', $rawConditions['type']], $query);
            }

            if (isset($rawConditions['parent_id'])) {
                $query = $this->repo->queryOnAField(['parent_id', '=', $rawConditions['parent_id']], $query);
            }

            if (isset($rawConditions['default'])) {
                $query = $this->repo->queryOnAField(['default', '=', $rawConditions['default']], $query);
            }

            if (isset($rawConditions['updated_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'updated_at', $rawConditions['updated_date']);
            }
            if (isset($rawConditions['created_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            $query = $this->repo->with($withs, $query);


            if (!is_null($paging)) {
                $this->applyPagination($query, $paging);
            }

            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repo->sort($query, $sort)->get();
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
     * @return Location
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): Location
    {
        DB::beginTransaction();
        try {
            #1 Create
            $record = $this->repo->create($param, $commandMetaInfo);
            DB::commit();
            #2 Return
            return $record;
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
     * @return Location
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): Location
    {
        $param['parent_id'] = $param['parent_id'] ?? null;
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->repo->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $record = $this->repo->update($param, $commandMetaInfo);
            DB::commit();
            return $record;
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
            $record = $this->repo->getSingleObject($id)->first();
            if ($record->schedulePort->count() || $record->vesselVoyage->count() || $record->transportSchedule->count()) {
                throw new CannotDeleteDBException();
            }
            if (empty($record))
                throw new RecordIsNotFoundException();
            $result = $this->repo->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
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
            $result = $this->repo->forceDelete(id: $id);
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
            $result = $this->repo->restore(id: $id, meta: $commandMetaInfo);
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

    public function linkDevice($id, $deviceId): bool
    {
        DB::beginTransaction();
        try {
            $record = $this->repo->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            $record->device_id = $deviceId;
            $result = $record->save();

            $position = $this->devicePositionRepo->getSingleObject($deviceId, 'device_id')->first();
            if ($position) {
                $record = $this->devicePositionRepo->update([
                    'device_id' => $deviceId,
                    'device_operation_id' => null,
                    'lat' => 0,
                    'long' => 0,
                    'position' => '0,0',
                    'status' => DeviceStatus::READY,
                ], null, 'device_id');
            } else {
                $record = $this->devicePositionRepo->create([
                    'device_id' => $deviceId,
                    'device_operation_id' => null,
                    'lat' => 0,
                    'long' => 0,
                    'position' => '0,0',
                    'status' => DeviceStatus::READY,
                ], null, );
            }

            $this->deviceRepos->update([
                'id' => $deviceId,
                'status' => DeviceStatus::IN_USE
            ], idColumnName: 'id');

            $this->voyageBargeLogRepo->createLog(
                activity: ActivityLogEnum::LINK_LOCATION,
                deviceId: $deviceId,
                locationId: $id,
            );

            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'linkDevice: ' . json_encode(['id' => $id, 'deviceId' => $deviceId]),
                previous: $ex
            );
        }
    }

    public function unlinkDevice($id): bool
    {
        DB::beginTransaction();
        try {
            $record = $this->repo->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            $deviceId = $record->device_id;
            $record->device_id = null;
            $result = $record->save();

            $this->deviceRepos->update([
                'id' => $deviceId,
                'status' => DeviceStatus::READY
            ], idColumnName: 'id');

            $this->voyageBargeLogRepo->createLog(
                activity: ActivityLogEnum::UNLINK_LOCATION,
                deviceId: $deviceId,
                locationId: $id,
            );

            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotUpdateDBException(
                message: 'unlinkDevice: ' . json_encode(['id' => $id]),
                previous: $ex
            );
        }
    }
}
