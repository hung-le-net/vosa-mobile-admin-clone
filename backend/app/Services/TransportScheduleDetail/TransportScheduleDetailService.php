<?php

namespace App\Services\TransportScheduleDetail;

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
use App\Models\TransportScheduleDetail;
use App\Repositories\TransportSchedule\ITransportScheduleRepository;
use App\Repositories\TransportScheduleDetail\ITransportScheduleDetailRepository;
use App\Repositories\VoyageBarge\IVoyageBargeRepository;
use Exception;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class TransportScheduleDetailService extends \App\Services\BaseService implements ITransportScheduleDetailService
{
    public function __construct(
        private ITransportScheduleDetailRepository $repos,
        private ITransportScheduleRepository $transportScheduleRepos,
        private IVoyageBargeRepository $voyageBargeRepos
    ) {
        $this->repos = $repos;
        $this->transportScheduleRepos = $transportScheduleRepos;
        $this->voyageBargeRepos = $voyageBargeRepos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return TransportScheduleDetail
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): TransportScheduleDetail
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
     * @return Collection<int,TransportScheduleDetail>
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

            if (isset($rawConditions['type'])) {
                $query = $this->repos->queryType($query, $rawConditions['type']);
            }

            if (isset($rawConditions['schedule_id'])) {
                $query = $this->repos->queryOnAField(['schedule_id', '=', $rawConditions['schedule_id']], $query);
            }

            if (isset($rawConditions['voyage_barge_id'])) {
                $query = $this->repos->queryOnAField(['voyage_barge_id', '=', $rawConditions['voyage_barge_id']], $query);
            }

            if (isset($rawConditions['ids'])) {
                $query = $this->repos->searchDetailIds($query, $rawConditions['ids']);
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
     * @return TransportScheduleDetail
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): TransportScheduleDetail
    {
        DB::beginTransaction();
        try {
            $loaded = isset($param['loaded']) ? $param['loaded'] : 0;
            $discharged = isset($param['discharged']) ? $param['discharged'] : 0;
            #1 Create
            $record = $this->repos->create([
                'schedule_number' => $this->repos->generateScheduleNumber($param['transport_schedule_id']),
                'schedule_id' => $param['transport_schedule_id'],
                'voyage_barge_id' => $param['voyage_barge_id'],
                'op_date' => $param['op_date'] ?? now(),
                'discharged' => $discharged,
                'loaded' => $loaded,
                'good_id' => $param['good_id'],
                'shift_id' => $param['shift_id'] ?? null,
            ], $commandMetaInfo);

            $this->transportScheduleRepos->updateTotalProductionActual($param['transport_schedule_id'], $loaded);
            $this->voyageBargeRepos->reCheckLoaded($param['voyage_barge_id']);
            $this->transportScheduleRepos->updateActive($param['transport_schedule_id']);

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
     * @return TransportScheduleDetail
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): TransportScheduleDetail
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
            $voyageBargeId = $record->voyage_barge_id;
            $this->transportScheduleRepos->updateTotalProductionActual($record->schedule_id, $record->loaded, false);
            $result = $this->repos->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            $this->voyageBargeRepos->reCheckLoaded($voyageBargeId);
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
}
