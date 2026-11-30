<?php

namespace App\Services\VoyageBargeDetailCustomer;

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
use App\Models\Good;
use App\Models\GoodUnit;
use App\Models\Unit;
use App\Repositories\VoyageBargeDetailCustomer\IVoyageBargeDetailCustomerRepository;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\RecordsNotFoundException;
use Illuminate\Support\Facades\DB;
use App\Models\VoyageBargeDetailCustomer;

class VoyageBargeDetailCustomerService extends \App\Services\BaseService implements IVoyageBargeDetailCustomerService
{
    private ?IVoyageBargeDetailCustomerRepository $repo = null;

    public function __construct(IVoyageBargeDetailCustomerRepository $repos)
    {
        $this->repo = $repos;
    }

    /**
     * Get single object of resources
     *
     * @param int $id
     * @param array<string> $withs
     * @return VoyageBargeDetailCustomer
     * @throws RecordIsNotFoundException
     */
    public function getSingleObject(int $id, array $withs = []): VoyageBargeDetailCustomer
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

            if (isset($rawConditions['transport_schedule_id'])) {
                $transportScheduleId = (int) $rawConditions['transport_schedule_id'];
                $query = $query->whereHas('voyageBarge.transportSchedule', function ($q) use ($transportScheduleId) {
                    $q->where('id', '=', $transportScheduleId);
                });
            }

            if (isset($rawConditions['id'])) {
                $query = $this->repo->queryOnAField(['id', '=', $rawConditions['id']], $query);
            }

            if (isset($rawConditions['identify_number'])) {
                $param = StringHelper::escapeLikeQueryParameter($rawConditions['identify_number']);
                $query = $this->repo->queryOnAField(["upper(identify_number)", 'LIKE BINARY', "upper(concat('%', ? , '%'))"], query: $query, positionalBindings: ['identify_number' => $param]);
            }

            if (isset($rawConditions['barge_status_id'])) {
                $query = $this->repo->queryOnAField(['barge_status_id', '=', $rawConditions['barge_status_id']], $query);
            }

            if (isset($rawConditions['voyage_barge_id'])) {
                $query = $this->repo->queryOnAField(['voyage_barge_id', '=', $rawConditions['voyage_barge_id']], $query);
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
     * @return VoyageBargeDetailCustomer
     * @throws CannotSaveToDBException
     */
    public function create(array $param, MetaInfo $commandMetaInfo = null): VoyageBargeDetailCustomer
    {
        DB::beginTransaction();
        try {
            #1 Create
            $param = [
                'voyage_barge_id' => $param['voyage_barge_id'],
                'owner_good_id' => $param['schedule_port']['owner_good_id'],
                'good_id' => $param['schedule_port']['good_id'],
                'schedule_bl_id' => $param['schedule_port']['schedule_bl_id'],
                'unit_id' => Unit::first()->id,
                'reg_quantity' => $param['reg_quantity'],
                'receive_quantity' => 0,
            ];
            $record = $this->repo->create($param, $commandMetaInfo);
            $this->repo->reCheckRegQuantity($param['voyage_barge_id']);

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
     * @return VoyageBargeDetailCustomer
     * @throws CannotUpdateDBException
     */
    public function update(int $id, array $param, MetaInfo $commandMetaInfo = null): VoyageBargeDetailCustomer
    {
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
            $this->repo->reCheckRegQuantity($record->voyage_barge_id);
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
            $voyageBargeId = $record->voyage_barge_id;

            if (empty($record))
                throw new RecordIsNotFoundException();
            $result = $this->repo->delete(id: $id, soft: $softDelete, meta: $commandMetaInfo);
            $this->repo->reCheckRegQuantity($voyageBargeId);
            DB::commit();
            return $result;
        } catch (\Exception $ex) {
            DB::rollBack();
            throw new CannotDeleteDBException(
                message: 'delete: ' . json_encode(['id' => $id, 'softDelete' => $softDelete]),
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

    /**
     * Get registrations by transport schedule
     *
     * @param int $transportScheduleId
     * @param array $rawConditions
     * @param PaginationInfo|null $paging
     * @param array<string> $withs
     * @return Collection
     * @throws ActionFailException
     */
    public function getRegistrationsBySchedule(int $transportScheduleId, array $rawConditions = [], PaginationInfo &$paging = null, array $withs = []): Collection
    {
        try {
            $basicFilter = new BasicFilter();
            $query = $this->repo->search($basicFilter);

            // Filter by transport schedule
            $query = $query->whereHas('scheduleBl', function ($q) use ($transportScheduleId) {
                $q->where('transport_schedule_id', '=', $transportScheduleId);
            });

            // Apply additional filters
            if (isset($rawConditions['partner_id'])) {
                $query = $query->where('partner_id', $rawConditions['partner_id']);
            }

            if (isset($rawConditions['good_id'])) {
                $query = $query->whereHas('scheduleBl', function ($q) use ($rawConditions) {
                    $q->where('good_id', $rawConditions['good_id']);
                });
            }

            if (isset($rawConditions['reg_quantity_min'])) {
                $query = $query->where('reg_quantity', '>=', $rawConditions['reg_quantity_min']);
            }

            if (isset($rawConditions['reg_quantity_max'])) {
                $query = $query->where('reg_quantity', '<=', $rawConditions['reg_quantity_max']);
            }

            // Apply date filters
            if (isset($rawConditions['created_date'])) {
                $query = $this->repo->queryOnDateRangeField($query, 'created_at', $rawConditions['created_date']);
            }

            // Load relationships
            $query = $this->repo->with(array_merge($withs, [
                'partner',
                'port',
                'scheduleBl',
                'scheduleBl.good',
                'scheduleBl.goodOwner',
                'scheduleBl.voyageBargeDetailCustomers',
                'scheduleBl.schedulePorts',
                'scheduleBl.schedulePorts.location',
            ]), $query);

            // Apply pagination
            if (!is_null($paging)) {
                try {
                    $paginator = $this->applyPagination($query, $paging);
                    return collect($paginator->items());
                } catch (\Exception $e) {
                    throw $e;
                }
            }

            // Apply sorting
            if (isset($rawConditions['sort'])) {
                $sort = SortInfo::parse($rawConditions['sort']);
                return $this->repo->sort($query, $sort)->get();
            }

            // Default sort by ID descending
            return $query->orderBy('id', 'desc')->get();
        } catch (Exception $e) {
            throw new ActionFailException(
                message: 'get registrations by schedule: ' . json_encode([
                    'transport_schedule_id' => $transportScheduleId,
                    'conditions' => $rawConditions,
                    'paging' => $paging,
                    'withs' => $withs
                ]),
                previous: $e
            );
        }
    }
}
