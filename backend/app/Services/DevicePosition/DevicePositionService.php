<?php

namespace App\Services\DevicePosition;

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
use App\Models\DeviceOperation;
use App\Models\DevicePosition;
use App\Repositories\Device\IDeviceRepository;
use App\Repositories\DeviceOperation\IDeviceOperationRepository;
use App\Repositories\DevicePosition\IDevicePositionRepository;
use App\Repositories\VoyageBargeLog\IVoyageBargeLogRepository;
use App\Services\Device\DeviceApiService;
use App\Services\DeviceOperation\DeviceOperationService;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Log;
use Throwable;

class DevicePositionService extends \App\Services\BaseService implements IDevicePositionService
{
    public function __construct(
        private IDevicePositionRepository $repos,
        private DeviceApiService $deviceApiService,
        private DeviceOperationService $deviceOperationService,
        private IDeviceOperationRepository $deviceOperationRepo,
        private IDeviceRepository $deviceRepos,
        private IVoyageBargeLogRepository $voyageBargeLogRepo,
    ) {
        $this->repos = $repos;
        $this->deviceApiService = $deviceApiService;
        $this->deviceOperationService = $deviceOperationService;
        $this->deviceOperationRepo = $deviceOperationRepo;
        $this->deviceRepos = $deviceRepos;
        $this->voyageBargeLogRepo = $voyageBargeLogRepo;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return DevicePosition
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): DevicePosition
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
     * @return Collection<int,DevicePosition>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function search(array $rawConditions, PaginationInfo &$paging = null, array $withs = [], bool $onlyTrashed = false): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: $onlyTrashed);

            if (isset($rawConditions['barge_name'])) {
                $query = $this->repos->searchByBargeName($rawConditions['barge_name'], $query);
            }

            if (isset($rawConditions['barge_id'])) {
                $query = $this->repos->searchByBargeId($rawConditions['barge_id'], $query);
            }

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
     * @return DevicePosition
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): DevicePosition
    {
        DB::beginTransaction();
        try {
            $deviceOperation = $this->deviceOperationRepo->getSingleObject($param['device_id'], 'device_id')->first();
            $existsVoyageBarge = DeviceOperation::where('voyage_barge_id', $param['voyage_barge_id'])->first();
            $existsVesselVoyage = DeviceOperation::where('vessel_voyage_id', $param['vessel_voyage_id'])->first();

            if ($deviceOperation) {
                $this->deviceOperationRepo->delete($param['device_id'], true, idColumnName: 'device_id');
                $this->deviceRepos->update([
                    'id' => $deviceOperation->device_id,
                    'status' => DeviceStatus::READY
                ], idColumnName: 'id');
            }
            if ($param['voyage_barge_id'] && $existsVoyageBarge) {
                $this->deviceOperationRepo->delete($existsVoyageBarge->device_id, true, idColumnName: 'device_id');
                $this->deviceRepos->update([
                    'id' => $existsVoyageBarge->device_id,
                    'status' => DeviceStatus::READY
                ], idColumnName: 'id');
            }
            if ($param['voyage_barge_id']) {
                $this->voyageBargeLogRepo->createLog(
                    activity: ActivityLogEnum::LINK_BARGE,
                    voyageBargeId: $param['voyage_barge_id'],
                    deviceId: $param['device_id'],
                    logDate: $param['log_date'] ?? null,
                );
            }
            if ($param['vessel_voyage_id'] && $existsVesselVoyage) {
                $this->deviceOperationRepo->delete($existsVesselVoyage->device_id, true, idColumnName: 'device_id');
                $this->deviceRepos->update([
                    'id' => $existsVesselVoyage->device_id,
                    'status' => DeviceStatus::READY
                ], idColumnName: 'id');
            }
            if ($param['vessel_voyage_id']) {
                $this->voyageBargeLogRepo->createLog(
                    activity: ActivityLogEnum::LINK_VESSEL,
                    vesselVoyageId: $param['vessel_voyage_id'],
                    deviceId: $param['device_id'],
                    logDate: $param['log_date'] ?? null,
                );
            }

            $deviceOperation = $this->deviceOperationService->create([
                'display_name' => $param['display_name'],
                'device_id' => $param['device_id'],
                'vessel_voyage_id' => $param['vessel_voyage_id'],
                'voyage_barge_id' => $param['voyage_barge_id'],
                'operation_id' => $param['operation_id'],
                'date_start' => $param['date_start'],
                'date_end' => $param['date_end'],
            ], $commandMetaInfo);
            $deviceOperationId = $deviceOperation->id;

            $position = $this->repos->getSingleObject($param['device_id'], 'device_id')->first();
            if ($position) {
                $record = $this->repos->update([
                    'device_id' => $param['device_id'],
                    'device_operation_id' => $deviceOperationId,
                    'lat' => 0,
                    'long' => 0,
                    'position' => '0,0',
                    'status' => DeviceStatus::READY,
                ], null, 'device_id');
            } else {
                $record = $this->repos->create([
                    'device_id' => $param['device_id'],
                    'device_operation_id' => $deviceOperationId,
                    'lat' => 0,
                    'long' => 0,
                    'position' => '0,0',
                    'status' => DeviceStatus::READY,
                ], null, );
            }

            $this->deviceRepos->update([
                'id' => $param['device_id'],
                'status' => DeviceStatus::IN_USE
            ], idColumnName: 'id');

            DB::commit();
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
     * @return DevicePosition
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): DevicePosition
    {
        DB::beginTransaction();
        try {
            #1: Can edit? -> Yes: move to #2 No: return Exception with error
            $record = $this->repos->getSingleObject($id)->first();
            if (empty($record))
                throw new RecordIsNotFoundException();
            #2: update
            $param = array_merge($param, [
                'id' => $record->id
            ]);
            $record = $this->repos->update($param, $commandMetaInfo);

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

    public function getLiveLink($id)
    {
        try {
            $liveUrl = config('app.device_api.live_url');
            $devicePosition = $this->repos->getSingleObject($id)->first();

            if (empty($devicePosition)) {
                throw new RecordIsNotFoundException();
            }
            $device = $devicePosition->device;
            $info = $this->deviceApiService->login($device->account, $device->password);

            if (!$info) {
                return $liveUrl;
            }
            $jSession = $info->jsession;
            $sn = $device->sn;

            $params = [
                'lang' => 'en',
                'devIdno' => $sn,
                'jsession' => $jSession
            ];

            return $liveUrl . '?' . http_build_query($params);
        } catch (\Exception $e) {
            Log::error('getLiveLink: ' . $e->getMessage());
            return $liveUrl;
        }

    }

    /**
     * Search list of items
     *
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection<int,DevicePosition>
     * @throws ActionFailException
     * @throws Throwable
     */
    public function searchForMap($rawConditions)
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repos->search($basicFilter, onlyTrashed: false);

            if (isset($rawConditions['transport_schedule_id'])) {
                $data = $query->get();
                $query = $this->repos->searchSchedule($rawConditions['transport_schedule_id'], $query);
                $this->updateDevicePosition($data);
                $query = $this->repos->searchSchedule($rawConditions['transport_schedule_id'], $query);
            } else {
                $query = $this->repos->queryOnAField(['id', '=', 0], $query);
            }

            return $query->get();
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'searchForMap: ' . $e->getMessage(),
                previous: $e
            );
        }
    }

    public function updateDevicePosition()
    {
        $basicFilter = new BasicFilter();
        $query = $this->repos->search($basicFilter, onlyTrashed: false);
        $data = $query->get();
        foreach ($data as $item) {
            $deviceId = $item->device_id;
            $position = $this->deviceApiService->getDeviceStatus($deviceId);
            if (is_null($position)) {
                continue;
            }
            $lat = $position->mlat;
            $long = $position->mlng;
            $position = $position->ps;

            $this->repos->updatePosition($deviceId, $lat, $long, $position);
        }

        return true;
    }

    public function unlinkDevice($data)
    {
        DB::beginTransaction();
        try {
            $deviceId = $data['id'];
            $voyageBargeId = $data['voyage_barge_id'] ?? null;
            $vesselVoyageId = $data['vessel_voyage_id'] ?? null;
            $logDate = $data['log_date'] ?? Carbon::parse(now())->format('Y-m-d H:i');
            $devicePosition = $this->repos->getSingleObject($deviceId, 'device_id')->first();
            if (empty($devicePosition)) {
                throw new RecordIsNotFoundException();
            }

            $deviceOperation = $this->deviceOperationRepo->getSingleObject($deviceId, 'device_id')->first();
            if (empty($deviceOperation)) {
                throw new RecordIsNotFoundException();
            }

            $this->voyageBargeLogRepo->createLog(
                activity: $voyageBargeId ? ActivityLogEnum::UNLINK_BARGE : ActivityLogEnum::UNLINK_VESSEL,
                voyageBargeId: $voyageBargeId,
                vesselVoyageId: $vesselVoyageId,
                deviceId: $deviceId,
                logDate: $logDate,
            );

            $this->deviceRepos->update([
                'id' => $deviceId,
                'status' => DeviceStatus::READY
            ], idColumnName: 'id');

            $this->deviceOperationRepo->delete($deviceId, true, idColumnName: 'device_id');
            $delete = $this->repos->delete($deviceId, true, idColumnName: 'device_id');
            DB::commit();
            return $delete;
        } catch (Exception $e) {
            DB::rollBack();
            throw new ActionFailException(
                message: 'unlinkDevice: ' . $e->getMessage(),
                previous: $e
            );
        }

    }
}
